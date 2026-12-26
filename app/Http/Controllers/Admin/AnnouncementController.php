<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAnnouncement;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AdminVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AnnouncementController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $history = AdminAnnouncement::query()
            ->orderByDesc('sent_at')
            ->orderByDesc('announcement_id')
            ->limit(25)
            ->get()
            ->map(fn (AdminAnnouncement $item): array => $this->formatAnnouncement($item))
            ->values()
            ->all();

        $sidebarCounts = $this->verificationService->sidebarCounts();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'history' => $history,
                'sidebar_counts' => $sidebarCounts,
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.announcements', [
            'admin' => $admin,
            'sidebarCounts' => $sidebarCounts,
            'history' => $history,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:2000'],
            'target_role' => ['required', 'string', Rule::in(['all', 'customer', 'umkm', 'investor'])],
        ]);

        $targetRole = $validated['target_role'];
        $now = now();

        try {
            $announcement = DB::transaction(function () use ($validated, $targetRole, $now): AdminAnnouncement {
                $userQuery = User::query()
                    ->whereNull('username_admin')
                    ->where('status_akun', 'aktif');

                if ($targetRole !== 'all') {
                    $profileRelation = match ($targetRole) {
                        'umkm' => 'umkmProfile',
                        'investor' => 'investorProfile',
                        default => 'customerProfile',
                    };

                    $userQuery->where(function ($query) use ($targetRole, $profileRelation): void {
                        $query->whereHas('roles', fn ($r) => $r->where('nama_role', $targetRole))
                            ->orWhereHas($profileRelation);
                    });
                }

                $recipientIds = $userQuery->pluck('user_id')->all();

                if ($recipientIds !== []) {
                    $rows = array_map(static fn (int $userId): array => [
                        'user_id' => $userId,
                        'jenis' => 'pengumuman',
                        'judul' => $validated['judul'],
                        'isi' => $validated['isi'],
                        'status_baca' => false,
                        'waktu' => $now,
                    ], $recipientIds);

                    foreach (array_chunk($rows, 500) as $chunk) {
                        UserNotification::query()->insert($chunk);
                    }
                }

                return AdminAnnouncement::query()->create([
                    'judul' => $validated['judul'],
                    'isi' => $validated['isi'],
                    'target_role' => $targetRole,
                    'recipient_count' => count($recipientIds),
                    'status' => 'terkirim',
                    'sent_by' => auth()->id(),
                    'sent_at' => $now,
                ]);
            });
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim pengumuman admin.', [
                'target_role' => $targetRole,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Pengumuman gagal dikirim. Silakan coba kembali.',
            ], 500);
        }

        return response()->json([
            'message' => 'Pengumuman berhasil dikirim ke '.$announcement->recipient_count.' penerima.',
            'announcement' => $this->formatAnnouncement($announcement),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAnnouncement(AdminAnnouncement $item): array
    {
        $targetLabel = match ($item->target_role) {
            'customer' => 'Customer',
            'umkm' => 'UMKM',
            'investor' => 'Investor',
            default => 'Semua pengguna',
        };

        $dt = $item->sent_at?->timezone('Asia/Jakarta');

        return [
            'id' => $item->getKey(),
            'judul' => $item->judul,
            'isi' => $item->isi,
            'target_role' => $item->target_role,
            'target_label' => $targetLabel,
            'recipient_count' => (int) $item->recipient_count,
            'date_label' => $dt?->format('d M Y') ?? '—',
            'time_label' => $dt?->format('H:i') ?? '',
            'status' => $item->status,
            'status_label' => $item->status === 'terkirim' ? 'Terkirim' : 'Gagal',
        ];
    }
}
