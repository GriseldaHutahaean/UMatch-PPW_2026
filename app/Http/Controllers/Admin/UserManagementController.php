<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationLog;
use App\Services\AdminVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in(['all', 'customer', 'umkm', 'investor'])],
            'status' => ['nullable', 'string', Rule::in(['all', 'aktif', 'nonaktif', 'diblokir'])],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'oldest'])],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $role = $validated['role'] ?? 'all';
        $status = $validated['status'] ?? 'all';
        $sort = $validated['sort'] ?? 'latest';

        $query = User::query()
            ->whereNull('username_admin')
            ->with(['roles', 'customerProfile', 'umkmProfile', 'investorProfile']);

        if ($search !== '') {
            $numericId = preg_replace('/[^0-9]/', '', $search);
            $query->where(function (Builder $builder) use ($search, $numericId): void {
                $builder->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");

                if ($numericId !== '') {
                    $builder->orWhere('user_id', (int) $numericId);
                }
            });
        }

        if ($role !== 'all') {
            $profileRelation = match ($role) {
                'customer' => 'customerProfile',
                'umkm' => 'umkmProfile',
                'investor' => 'investorProfile',
            };
            $query->where(function (Builder $builder) use ($role, $profileRelation): void {
                $builder->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('nama_role', $role))
                    ->orWhereHas($profileRelation);
            });
        }

        if ($status !== 'all') {
            $aliases = $this->statusAliases($status);
            $placeholders = implode(', ', array_fill(0, count($aliases), '?'));
            $query->whereRaw("LOWER(status_akun) IN ({$placeholders})", $aliases);
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at')->orderBy('user_id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('user_id');
        }

        $users = $query->paginate(10)->withQueryString();
        $stats = $this->computeStats();
        $sidebarCounts = $this->verificationService->sidebarCounts();
        $formattedRows = collect($users->items())->map(fn (User $user): array => $this->formatTableRow($user))->values()->all();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'rows' => $formattedRows,
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'total' => $users->total(),
                    'links_html' => $users->links()->toHtml(),
                ],
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.users', [
            'admin' => $admin,
            'users' => $users,
            'formattedRows' => $formattedRows,
            'stats' => $stats,
            'sidebarCounts' => $sidebarCounts,
            'filters' => [
                'q' => $search,
                'role' => $role,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        abort_if($user->username_admin !== null || $user->hasRole('admin'), 404);

        $user->load(['roles', 'customerProfile', 'umkmProfile', 'investorProfile', 'statusUpdatedBy', 'accountLogs']);

        $statusMeta = $this->statusMeta($user->status_akun);

        return response()->json([
            'id' => $user->getKey(),
            'code' => $this->formatCode($user->getKey()),
            'nama' => $user->nama,
            'email' => $user->email,
            'no_hp' => $user->no_hp ?: 'Belum diisi',
            'initials' => $this->userInitials($user->nama),
            'foto_profil' => $user->foto_profil,
            'roles' => $this->resolveUserRoles($user),
            'status_raw' => $user->status_akun,
            'status' => $statusMeta,
            'catatan_status' => $user->catatan_status,
            'status_updated_at_label' => $this->verificationService->formatDateTime($user->status_updated_at),
            'status_updated_by_name' => $user->statusUpdatedBy?->getAdminDisplayName(),
            'joined_at_label' => $this->verificationService->formatDateTime($user->created_at),
            'umkm_profile' => $user->umkmProfile ? [
                'nama_usaha' => $user->umkmProfile->nama_usaha,
                'kategori_usaha' => $user->umkmProfile->kategori_usaha,
                'alamat_usaha' => $user->umkmProfile->alamat_usaha ?: 'Belum diisi',
                'status_verifikasi' => $this->verificationService->statusMeta($user->umkmProfile->status_verifikasi)['label'],
            ] : null,
            'investor_profile' => $user->investorProfile ? [
                'jenis_investor' => $user->investorProfile->jenis_investor,
                'pekerjaan' => $user->investorProfile->pekerjaan,
                'tingkat_risiko' => $user->investorProfile->tingkat_risiko,
                'status_verifikasi' => $this->verificationService->statusMeta($user->investorProfile->status_verifikasi)['label'],
            ] : null,
            'history' => $user->accountLogs->map(fn (VerificationLog $log): array => [
                'id' => $log->getKey(),
                'action' => $log->action,
                'action_label' => $this->actionLabel($log->action),
                'previous_status' => $this->statusMeta($log->previous_status)['label'],
                'new_status' => $this->statusMeta($log->new_status)['label'],
                'admin_name' => $log->admin_name,
                'reason' => $log->reason,
                'decided_at_label' => $this->verificationService->formatDateTime($log->decided_at),
            ])->values()->all(),
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        abort_if($user->username_admin !== null || $user->hasRole('admin'), 403, 'Akun administrator internal tidak dapat diubah dari halaman ini.');

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['deactivate', 'block', 'activate'])],
            'reason' => ['required_if:action,block', 'nullable', 'string', 'min:5', 'max:1000'],
            'expected_status' => ['nullable', 'string', 'max:50'],
        ], [
            'reason.required_if' => 'Alasan pemblokiran wajib diisi.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        /** @var User $admin */
        $admin = auth()->user();
        $reason = isset($validated['reason']) ? trim($validated['reason']) : null;

        $spec = match ($validated['action']) {
            'deactivate' => ['status' => 'nonaktif', 'auditAction' => 'deactivated', 'notifTitle' => 'Akun dinonaktifkan', 'notifBody' => 'Akun UMatch Anda dinonaktifkan oleh administrator.'.($reason ? " Alasan: {$reason}" : '')],
            'block' => ['status' => 'diblokir', 'auditAction' => 'blocked', 'notifTitle' => 'Akun diblokir', 'notifBody' => "Akun UMatch Anda diblokir karena melanggar ketentuan platform. Alasan: {$reason}"],
            'activate' => ['status' => 'aktif', 'auditAction' => 'activated', 'notifTitle' => 'Akun diaktifkan kembali', 'notifBody' => 'Akun UMatch Anda telah diaktifkan kembali oleh administrator.'],
        };

        $result = DB::transaction(function () use ($user, $validated, $spec, $reason, $admin): array {
            $locked = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $currentMeta = $this->statusMeta($locked->status_akun);

            if (isset($validated['expected_status']) && $validated['expected_status'] !== '' && $validated['expected_status'] !== $locked->status_akun) {
                return [
                    'conflict' => true,
                    'message' => "Status akun baru saja berubah (saat ini: {$currentMeta['label']}). Muat ulang detail sebelum melanjutkan.",
                ];
            }

            if ($currentMeta['key'] === $spec['status']) {
                return [
                    'conflict' => true,
                    'message' => "Akun ini sudah berstatus {$currentMeta['label']}.",
                ];
            }

            $previousStatus = $locked->status_akun;

            $locked->forceFill([
                'status_akun' => $spec['status'],
                'catatan_status' => $validated['action'] === 'activate' ? null : $reason,
                'status_updated_at' => now(),
                'status_updated_by' => $admin->getKey(),
            ])->save();

            if ($spec['status'] !== 'aktif' && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $locked->getKey())->delete();
            }

            VerificationLog::query()->create([
                'verifiable_type' => 'user',
                'verifiable_id' => $locked->getKey(),
                'admin_id' => $admin->getKey(),
                'admin_name' => $admin->getAdminDisplayName(),
                'action' => $spec['auditAction'],
                'previous_status' => $previousStatus,
                'new_status' => $spec['status'],
                'reason' => $reason,
                'decided_at' => now(),
            ]);

            UserNotification::query()->create([
                'user_id' => $locked->getKey(),
                'jenis' => 'akun',
                'judul' => $spec['notifTitle'],
                'isi' => $spec['notifBody'],
                'status_baca' => false,
                'waktu' => now(),
            ]);

            return [
                'conflict' => false,
                'user' => $locked,
            ];
        });

        if ($result['conflict']) {
            return response()->json(['message' => $result['message']], 409);
        }

        return response()->json([
            'message' => "Status akun {$user->nama} berhasil diperbarui.",
            'status' => $this->statusMeta($result['user']->status_akun),
            'stats' => $this->computeStats(),
            'sidebar_counts' => $this->verificationService->sidebarCounts(),
        ]);
    }

    /**
     * @return array{total_accounts: int, total_accounts_formatted: string, active_accounts: int, inactive_accounts: int, blocked_accounts: int}
     */
    private function computeStats(): array
    {
        $base = User::query()->whereNull('username_admin');
        $total = (clone $base)->count();
        $active = (clone $base)->whereRaw('LOWER(status_akun) IN (?, ?)', ['aktif', 'active'])->count();
        $inactive = (clone $base)->whereRaw('LOWER(status_akun) IN (?, ?)', ['nonaktif', 'inactive'])->count();
        $blocked = (clone $base)->whereRaw('LOWER(status_akun) IN (?, ?)', ['diblokir', 'blocked'])->count();

        return [
            'total_accounts' => $total,
            'total_accounts_formatted' => number_format($total, 0, ',', '.'),
            'active_accounts' => $active,
            'inactive_accounts' => $inactive,
            'blocked_accounts' => $blocked,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTableRow(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'code' => $this->formatCode($user->getKey()),
            'nama' => $user->nama,
            'email' => $user->email,
            'initials' => $this->userInitials($user->nama),
            'roles' => $this->resolveUserRoles($user),
            'joined_at_label' => $this->verificationService->formatDate($user->created_at),
            'status_raw' => $user->status_akun,
            'status' => $this->statusMeta($user->status_akun),
        ];
    }

    /**
     * @return list<array{key: string, label: string, badgeClass: string}>
     */
    private function resolveUserRoles(User $user): array
    {
        $roleKeys = $user->roles->pluck('nama_role')->map(fn ($r) => strtolower((string) $r))->all();

        if ($user->customerProfile !== null && ! in_array('customer', $roleKeys, true)) {
            $roleKeys[] = 'customer';
        }
        if ($user->umkmProfile !== null && ! in_array('umkm', $roleKeys, true)) {
            $roleKeys[] = 'umkm';
        }
        if ($user->investorProfile !== null && ! in_array('investor', $roleKeys, true)) {
            $roleKeys[] = 'investor';
        }

        $roles = [];
        foreach (['customer', 'umkm', 'investor'] as $key) {
            if (! in_array($key, $roleKeys, true)) {
                continue;
            }
            $roles[] = match ($key) {
                'customer' => ['key' => 'customer', 'label' => 'Customer', 'badgeClass' => 'border-sky-200 bg-sky-50 text-sky-700'],
                'umkm' => ['key' => 'umkm', 'label' => 'UMKM', 'badgeClass' => 'border-teal-200 bg-teal-50 text-teal-700'],
                'investor' => ['key' => 'investor', 'label' => 'Investor', 'badgeClass' => 'border-violet-200 bg-violet-50 text-violet-700'],
            };
        }

        return $roles;
    }

    /**
     * @return array{key: string, label: string, badgeClass: string}
     */
    private function statusMeta(?string $status): array
    {
        $normalized = strtolower(trim((string) $status));

        return match ($normalized) {
            'nonaktif', 'inactive' => [
                'key' => 'nonaktif',
                'label' => 'Inactive',
                'badgeClass' => 'border-amber-200 bg-amber-50 text-amber-700',
            ],
            'diblokir', 'blocked' => [
                'key' => 'diblokir',
                'label' => 'Blocked',
                'badgeClass' => 'border-rose-200 bg-rose-50 text-rose-700',
            ],
            default => [
                'key' => 'aktif',
                'label' => 'Active',
                'badgeClass' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            ],
        };
    }

    /**
     * @return list<string>
     */
    private function statusAliases(string $status): array
    {
        return match ($status) {
            'nonaktif' => ['nonaktif', 'inactive'],
            'diblokir' => ['diblokir', 'blocked'],
            default => ['aktif', 'active'],
        };
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'deactivated' => 'Dinonaktifkan',
            'blocked' => 'Diblokir',
            'activated' => 'Diaktifkan Kembali',
            default => ucfirst($action),
        };
    }

    private function formatCode(int $id): string
    {
        return 'USR-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    private function userInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($words) && count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
        }

        return mb_strtoupper(mb_substr(trim($name), 0, 2));
    }
}
