<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Models\User;
use App\Services\AdminVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromotionManagementController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $promotions = Promotion::query()
            ->orderByDesc('promotion_id')
            ->get()
            ->map(fn (Promotion $promo): array => $this->formatPromotion($promo))
            ->values()
            ->all();

        $sidebarCounts = $this->verificationService->sidebarCounts();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'promotions' => $promotions,
                'sidebar_counts' => $sidebarCounts,
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.promotions', [
            'admin' => $admin,
            'sidebarCounts' => $sidebarCounts,
            'promotions' => $promotions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePromotion($request);

        $promotion = Promotion::query()->create($validated);

        return response()->json([
            'message' => 'Kampanye promosi berhasil dibuat.',
            'promotion' => $this->formatPromotion($promotion),
        ], 201);
    }

    public function update(Request $request, Promotion $promotion): JsonResponse
    {
        $validated = $this->validatePromotion($request);

        $promotion->update($validated);
        $promotion->refresh();

        return response()->json([
            'message' => 'Kampanye promosi berhasil diperbarui.',
            'promotion' => $this->formatPromotion($promotion),
        ]);
    }

    public function toggle(Promotion $promotion): JsonResponse
    {
        $nextStatus = strtolower((string) ($promotion->status ?? 'aktif')) === 'nonaktif'
            ? 'aktif'
            : 'nonaktif';

        $promotion->update(['status' => $nextStatus]);
        $promotion->refresh();

        return response()->json([
            'message' => $nextStatus === 'aktif'
                ? 'Kampanye promosi diaktifkan.'
                : 'Kampanye promosi dinonaktifkan.',
            'promotion' => $this->formatPromotion($promotion),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePromotion(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', Rule::in(['flash_sale', 'banner', 'voucher'])],
            'diskon' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_pengguna' => ['required', 'string', Rule::in(['semua', 'customer', 'umkm', 'investor'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'string', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal berakhir harus sama dengan atau setelah tanggal mulai.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPromotion(Promotion $promo): array
    {
        $jenis = $promo->jenis ?: 'flash_sale';
        $target = $promo->target_pengguna ?: 'customer';
        $effective = $promo->effectiveStatus();

        $theme = match ($jenis) {
            'voucher' => [
                'type_label' => 'Voucher',
                'card_accent' => 'border-t-4 border-t-orange-500',
                'type_badge' => 'bg-orange-50 text-orange-700 border-orange-200',
            ],
            'banner' => [
                'type_label' => 'Banner Beranda',
                'card_accent' => 'border-t-4 border-t-slate-800',
                'type_badge' => 'bg-slate-100 text-slate-800 border-slate-300',
            ],
            default => [
                'type_label' => 'Flash Sale',
                'card_accent' => 'border-t-4 border-t-[#009e91]',
                'type_badge' => 'bg-teal-50 text-[#009e91] border-teal-200',
            ],
        };

        $statusMeta = match ($effective) {
            'aktif' => ['label' => 'Aktif', 'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'terjadwal' => ['label' => 'Terjadwal', 'badgeClass' => 'bg-blue-50 text-blue-700 border-blue-200'],
            'berakhir' => ['label' => 'Berakhir', 'badgeClass' => 'bg-slate-100 text-slate-600 border-slate-200'],
            default => ['label' => 'Nonaktif', 'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-200'],
        };

        $targetCount = $this->countTargetUsers($target);
        $targetLabel = match ($target) {
            'semua' => 'Semua Pengguna',
            'umkm' => 'UMKM',
            'investor' => 'Investor',
            default => 'Customer',
        };

        return [
            'id' => $promo->getKey(),
            'judul' => $promo->judul,
            'jenis' => $jenis,
            'type_label' => $theme['type_label'],
            'card_accent' => $theme['card_accent'],
            'type_badge' => $theme['type_badge'],
            'diskon' => (float) $promo->diskon,
            'diskon_formatted' => rtrim(rtrim(number_format((float) $promo->diskon, 2, ',', '.'), '0'), ',').'%',
            'target_pengguna' => $target,
            'target_label' => $targetLabel,
            'target_count' => $targetCount,
            'target_summary' => $targetLabel.' ('.number_format($targetCount, 0, ',', '.').' akun)',
            'tanggal_mulai' => $promo->tanggal_mulai?->format('Y-m-d') ?? '',
            'tanggal_selesai' => $promo->tanggal_selesai?->format('Y-m-d') ?? '',
            'tanggal_mulai_label' => $promo->tanggal_mulai?->format('d M Y') ?? '—',
            'tanggal_selesai_label' => $promo->tanggal_selesai?->format('d M Y') ?? '—',
            'manual_status' => strtolower((string) ($promo->status ?? 'aktif')),
            'effective_status' => $effective,
            'status_meta' => $statusMeta,
        ];
    }

    private function countTargetUsers(string $target): int
    {
        $query = User::query()
            ->whereNull('username_admin')
            ->where('status_akun', 'aktif');

        if ($target === 'semua') {
            return $query->count();
        }

        $relation = match ($target) {
            'umkm' => 'umkmProfile',
            'investor' => 'investorProfile',
            default => 'customerProfile',
        };

        return $query->where(function ($q) use ($target, $relation): void {
            $q->whereHas('roles', fn ($r) => $r->where('nama_role', $target))
                ->orWhereHas($relation);
        })->count();
    }
}
