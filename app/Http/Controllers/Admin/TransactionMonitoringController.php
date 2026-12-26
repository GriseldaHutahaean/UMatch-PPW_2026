<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminTransactionFlag;
use App\Models\Investment;
use App\Models\Order;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\AdminVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionMonitoringController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', Rule::in(['all', 'order', 'investment'])],
            'range' => ['nullable', 'string', Rule::in(['all', 'today', '7d', '30d', 'custom'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = mb_strtolower(trim((string) ($validated['q'] ?? '')));
        $type = $validated['type'] ?? 'all';
        $range = $validated['range'] ?? 'all';
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        [$from, $to] = $this->resolveDateWindow($range, $startDate, $endDate);

        $flagsMap = $this->loadFlagsMap();
        $records = collect();

        if ($type === 'all' || $type === 'order') {
            $orderQuery = Order::query()
                ->with(['customerProfile.user', 'umkmProfile', 'payment'])
                ->orderByDesc('tanggal_pesanan')
                ->orderByDesc('order_id');

            if ($from !== null) {
                $orderQuery->where('tanggal_pesanan', '>=', $from);
            }
            if ($to !== null) {
                $orderQuery->where('tanggal_pesanan', '<=', $to);
            }

            $orders = $orderQuery->get()->map(fn (Order $order): array => $this->formatOrderRow($order, $flagsMap));
            $records = $records->concat($orders);
        }

        if ($type === 'all' || $type === 'investment') {
            $investmentQuery = Investment::query()
                ->with(['offer.umkmProfile', 'offer.investorProfile.user'])
                ->orderByDesc('tanggal_investasi')
                ->orderByDesc('investment_id');

            if ($from !== null) {
                $investmentQuery->where('tanggal_investasi', '>=', $from);
            }
            if ($to !== null) {
                $investmentQuery->where('tanggal_investasi', '<=', $to);
            }

            $investments = $investmentQuery->get()->map(fn (Investment $inv): array => $this->formatInvestmentRow($inv, $flagsMap));
            $records = $records->concat($investments);
        }

        if ($search !== '') {
            $records = $records->filter(function (array $row) use ($search): bool {
                return str_contains(mb_strtolower($row['code']), $search)
                    || str_contains(mb_strtolower($row['parties']), $search)
                    || str_contains(mb_strtolower($row['payment_method']), $search);
            });
        }

        $sorted = $records->sortByDesc('timestamp')->values();
        $perPage = 10;
        $currentPage = (int) ($validated['page'] ?? 1);
        $pagedItems = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $pagedItems,
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $stats = $this->computeSummaryStats();
        $sidebarCounts = $this->verificationService->sidebarCounts();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'rows' => $pagedItems->all(),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'total' => $paginator->total(),
                    'links_html' => $paginator->links()->toHtml(),
                ],
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.transactions', [
            'admin' => $admin,
            'sidebarCounts' => $sidebarCounts,
            'stats' => $stats,
            'rows' => $pagedItems->all(),
            'paginator' => $paginator,
            'filters' => [
                'q' => $validated['q'] ?? '',
                'type' => $type,
                'range' => $range,
                'start_date' => $startDate ?? '',
                'end_date' => $endDate ?? '',
            ],
        ]);
    }

    public function show(string $type, int $id): JsonResponse
    {
        abort_unless(in_array($type, ['order', 'investment'], true), 404);

        $flag = Schema::hasTable('admin_transaction_flags')
            ? AdminTransactionFlag::query()
                ->where('transaction_type', $type)
                ->where('transaction_id', $id)
                ->first()
            : null;

        if ($type === 'order') {
            $order = Order::query()
                ->with(['customerProfile.user', 'umkmProfile', 'payment', 'items.product'])
                ->findOrFail($id);

            return response()->json([
                'type' => 'order',
                'id' => $order->getKey(),
                'code' => '#ORD-'.str_pad((string) $order->getKey(), 5, '0', STR_PAD_LEFT),
                'type_label' => 'Pesanan Produk',
                'date_label' => $order->tanggal_pesanan ? Carbon::parse($order->tanggal_pesanan)->timezone('Asia/Jakarta')->format('d M Y, H:i') : '—',
                'parties' => [
                    'primary_label' => 'Customer',
                    'primary_value' => $order->customerProfile?->user?->nama ?? 'Customer',
                    'secondary_label' => 'UMKM',
                    'secondary_value' => $order->umkmProfile?->nama_usaha ?? 'UMKM',
                ],
                'amount_formatted' => 'Rp '.number_format((float) $order->total, 0, ',', '.'),
                'payment_method' => $order->payment?->metode ?? 'Belum dipilih',
                'payment_status' => $this->mapPaymentStatus($order->payment?->status_bayar),
                'status' => $this->mapOrderStatus($order->status_pesanan, $flag !== null),
                'address' => $order->alamat_pengiriman,
                'items' => $order->items->map(fn ($item): array => [
                    'name' => $item->product?->nama_produk ?? 'Produk',
                    'qty' => (int) $item->jumlah,
                    'subtotal' => 'Rp '.number_format((float) ($item->harga_satuan * $item->jumlah), 0, ',', '.'),
                ])->values()->all(),
                'is_flagged' => $flag !== null,
                'flag_reason' => $flag?->reason,
            ]);
        }

        $investment = Investment::query()
            ->with(['offer.umkmProfile', 'offer.investorProfile.user'])
            ->findOrFail($id);

        return response()->json([
            'type' => 'investment',
            'id' => $investment->getKey(),
            'code' => '#INV-'.str_pad((string) $investment->getKey(), 5, '0', STR_PAD_LEFT),
            'type_label' => 'Investasi UMKM',
            'date_label' => $investment->tanggal_investasi ? Carbon::parse($investment->tanggal_investasi)->timezone('Asia/Jakarta')->format('d M Y, H:i') : '—',
            'parties' => [
                'primary_label' => 'Investor',
                'primary_value' => $investment->offer?->investorProfile?->user?->nama ?? 'Investor',
                'secondary_label' => 'UMKM Penerima',
                'secondary_value' => $investment->offer?->umkmProfile?->nama_usaha ?? 'UMKM',
            ],
            'amount_formatted' => 'Rp '.number_format((float) $investment->nominal, 0, ',', '.'),
            'payment_method' => 'Transfer Investasi',
            'payment_status' => $this->mapInvestmentStatus($investment->status_investasi, false),
            'status' => $this->mapInvestmentStatus($investment->status_investasi, $flag !== null),
            'address' => null,
            'items' => [],
            'return_formatted' => $investment->return_diterima !== null
                ? 'Rp '.number_format((float) $investment->return_diterima, 0, ',', '.')
                : 'Belum ada return',
            'is_flagged' => $flag !== null,
            'flag_reason' => $flag?->reason,
        ]);
    }

    public function toggleFlag(Request $request, string $type, int $id): JsonResponse
    {
        abort_unless(in_array($type, ['order', 'investment'], true), 404);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($type === 'order') {
            Order::query()->findOrFail($id);
        } else {
            Investment::query()->findOrFail($id);
        }

        if (! Schema::hasTable('admin_transaction_flags')) {
            return response()->json(['message' => 'Tabel penandaan aktivitas belum tersedia.'], 503);
        }

        $existing = AdminTransactionFlag::query()
            ->where('transaction_type', $type)
            ->where('transaction_id', $id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return response()->json([
                'flagged' => false,
                'message' => 'Penandaan aktivitas berhasil dilepas.',
                'flagged_count' => AdminTransactionFlag::query()->count(),
            ]);
        }

        $flag = AdminTransactionFlag::query()->create([
            'transaction_type' => $type,
            'transaction_id' => $id,
            'reason' => filled($validated['reason'] ?? null)
                ? trim((string) $validated['reason'])
                : 'Ditandai oleh Admin untuk peninjauan aktivitas.',
            'flagged_by' => auth()->id(),
            'flagged_at' => now(),
        ]);

        app(AdminNotificationService::class)->notifyAdmins(
            jenis: 'sistem_flag',
            judul: 'Aktivitas transaksi ditandai',
            isi: 'Transaksi '.strtoupper($type).' #'.$id.' ditandai untuk peninjauan sistem.',
            senderRole: 'sistem',
            targetUrl: route('admin.transactions'),
            dedupeKey: "tx_flag:{$type}:{$id}",
        );

        return response()->json([
            'flagged' => true,
            'message' => 'Aktivitas berhasil ditandai untuk peninjauan sistem.',
            'flagged_count' => AdminTransactionFlag::query()->count(),
        ]);
    }

    /**
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    private function resolveDateWindow(string $range, ?string $startDate, ?string $endDate): array
    {
        $now = now('Asia/Jakarta');

        return match ($range) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '30d' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'custom' => [
                $startDate ? Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay() : null,
                $endDate ? Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay() : null,
            ],
            default => [null, null],
        };
    }

    /**
     * @return Collection<string, AdminTransactionFlag>
     */
    private function loadFlagsMap(): Collection
    {
        if (! Schema::hasTable('admin_transaction_flags')) {
            return collect();
        }

        return AdminTransactionFlag::query()
            ->get()
            ->keyBy(fn (AdminTransactionFlag $flag): string => $flag->transaction_type.':'.$flag->transaction_id);
    }

    /**
     * @return array<string, mixed>
     */
    private function computeSummaryStats(): array
    {
        $startOfMonth = now('Asia/Jakarta')->startOfMonth();

        $monthlyOrders = (float) Order::query()
            ->where('tanggal_pesanan', '>=', $startOfMonth)
            ->whereRaw('LOWER(status_pesanan) NOT IN (?, ?, ?, ?)', ['dibatalkan', 'cancelled', 'gagal', 'failed'])
            ->sum('total');

        $completedInvestments = (float) Investment::query()
            ->whereRaw('LOWER(status_investasi) IN (?, ?, ?, ?)', ['selesai', 'completed', 'active', 'aktif'])
            ->sum('nominal');

        $flaggedCount = Schema::hasTable('admin_transaction_flags')
            ? AdminTransactionFlag::query()->count()
            : 0;

        return [
            'monthly_order_value' => $monthlyOrders,
            'monthly_order_value_formatted' => 'Rp '.number_format($monthlyOrders, 0, ',', '.'),
            'completed_investment_value' => $completedInvestments,
            'completed_investment_value_formatted' => 'Rp '.number_format($completedInvestments, 0, ',', '.'),
            'flagged_count' => $flaggedCount,
            'flagged_count_formatted' => number_format($flaggedCount, 0, ',', '.'),
        ];
    }

    /**
     * @param  Collection<string, AdminTransactionFlag>  $flagsMap
     * @return array<string, mixed>
     */
    private function formatOrderRow(Order $order, Collection $flagsMap): array
    {
        $flag = $flagsMap->get('order:'.$order->getKey());
        $customerName = $order->customerProfile?->user?->nama ?? 'Customer';
        $umkmName = $order->umkmProfile?->nama_usaha ?? 'UMKM';
        $dt = $order->tanggal_pesanan ? Carbon::parse($order->tanggal_pesanan)->timezone('Asia/Jakarta') : null;

        return [
            'type' => 'order',
            'id' => $order->getKey(),
            'code' => '#ORD-'.str_pad((string) $order->getKey(), 5, '0', STR_PAD_LEFT),
            'type_label' => 'Pesanan',
            'type_badge' => 'bg-teal-50 text-[#009e91] border-teal-200',
            'timestamp' => $dt?->timestamp ?? 0,
            'date_label' => $dt ? $dt->format('d M Y') : '—',
            'time_label' => $dt ? $dt->format('H:i') : '',
            'parties' => "{$customerName} → {$umkmName}",
            'amount_formatted' => 'Rp '.number_format((float) $order->total, 0, ',', '.'),
            'payment_method' => $order->payment?->metode ?? 'Belum dipilih',
            'status' => $this->mapOrderStatus($order->status_pesanan, $flag !== null),
            'is_flagged' => $flag !== null,
        ];
    }

    /**
     * @param  Collection<string, AdminTransactionFlag>  $flagsMap
     * @return array<string, mixed>
     */
    private function formatInvestmentRow(Investment $investment, Collection $flagsMap): array
    {
        $flag = $flagsMap->get('investment:'.$investment->getKey());
        $investorName = $investment->offer?->investorProfile?->user?->nama ?? 'Investor';
        $umkmName = $investment->offer?->umkmProfile?->nama_usaha ?? 'UMKM';
        $dt = $investment->tanggal_investasi ? Carbon::parse($investment->tanggal_investasi)->timezone('Asia/Jakarta') : null;

        return [
            'type' => 'investment',
            'id' => $investment->getKey(),
            'code' => '#INV-'.str_pad((string) $investment->getKey(), 5, '0', STR_PAD_LEFT),
            'type_label' => 'Investasi',
            'type_badge' => 'bg-blue-50 text-blue-700 border-blue-200',
            'timestamp' => $dt?->timestamp ?? 0,
            'date_label' => $dt ? $dt->format('d M Y') : '—',
            'time_label' => $dt ? $dt->format('H:i') : '',
            'parties' => "{$investorName} → {$umkmName}",
            'amount_formatted' => 'Rp '.number_format((float) $investment->nominal, 0, ',', '.'),
            'payment_method' => 'Transfer Investasi',
            'status' => $this->mapInvestmentStatus($investment->status_investasi, $flag !== null),
            'is_flagged' => $flag !== null,
        ];
    }

    /**
     * @return array{label: string, badgeClass: string}
     */
    private function mapOrderStatus(?string $status, bool $isFlagged): array
    {
        if ($isFlagged) {
            return ['label' => 'Ditinjau sistem', 'badgeClass' => 'bg-amber-50 text-amber-700 border-amber-200'];
        }

        return match (strtolower((string) $status)) {
            'selesai', 'completed' => ['label' => 'Selesai', 'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'diproses', 'dikirim', 'processing' => ['label' => 'Dalam proses', 'badgeClass' => 'bg-blue-50 text-blue-700 border-blue-200'],
            'dibatalkan', 'cancelled' => ['label' => 'Dibatalkan', 'badgeClass' => 'bg-slate-100 text-slate-600 border-slate-200'],
            'gagal', 'failed' => ['label' => 'Gagal', 'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-200'],
            default => ['label' => 'Menunggu pembayaran', 'badgeClass' => 'bg-amber-50 text-amber-700 border-amber-200'],
        };
    }

    /**
     * @return array{label: string, badgeClass: string}
     */
    private function mapPaymentStatus(?string $status): array
    {
        return match (strtolower((string) $status)) {
            'lunas', 'paid', 'selesai', 'settled' => ['label' => 'Lunas', 'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'gagal', 'failed' => ['label' => 'Gagal', 'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-200'],
            'dibatalkan', 'cancelled' => ['label' => 'Dibatalkan', 'badgeClass' => 'bg-slate-100 text-slate-600 border-slate-200'],
            default => ['label' => 'Menunggu pembayaran', 'badgeClass' => 'bg-amber-50 text-amber-700 border-amber-200'],
        };
    }

    /**
     * @return array{label: string, badgeClass: string}
     */
    private function mapInvestmentStatus(?string $status, bool $isFlagged): array
    {
        if ($isFlagged) {
            return ['label' => 'Ditinjau sistem', 'badgeClass' => 'bg-amber-50 text-amber-700 border-amber-200'];
        }

        return match (strtolower((string) $status)) {
            'selesai', 'completed', 'active', 'aktif' => ['label' => 'Selesai', 'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'dibatalkan', 'cancelled' => ['label' => 'Dibatalkan', 'badgeClass' => 'bg-slate-100 text-slate-600 border-slate-200'],
            'gagal', 'failed' => ['label' => 'Gagal', 'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-200'],
            default => ['label' => 'Dalam proses', 'badgeClass' => 'bg-blue-50 text-blue-700 border-blue-200'],
        };
    }
}
