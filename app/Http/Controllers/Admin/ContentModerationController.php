<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SocialPost;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationLog;
use App\Services\AdminVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentModerationController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'string', Rule::in(['overview', 'products', 'promotions', 'queue', 'history', 'notifications'])],
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'umkm_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', Rule::in(['all', 'disetujui', 'menunggu', 'under_review', 'tersembunyi', 'perlu_revisi', 'ditolak'])],
            'action' => ['nullable', 'string', Rule::in(['all', 'approved', 'under_review', 'hidden', 'revision_requested', 'deleted'])],
            'content_type' => ['nullable', 'string', Rule::in(['all', 'product', 'social_post'])],
            'admin_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'oldest', 'name_asc'])],
        ]);

        $tab = $validated['tab'] ?? 'overview';
        $search = trim((string) ($validated['q'] ?? ''));
        $status = $validated['status'] ?? 'all';
        $sort = $validated['sort'] ?? 'latest';

        $stats = $this->computeStats();
        $sidebarCounts = $this->verificationService->sidebarCounts();

        $payload = match ($tab) {
            'products' => $this->buildProductsTab($request, $search, $validated['category_id'] ?? null, $validated['umkm_id'] ?? null, $status, $sort),
            'promotions' => $this->buildPromotionsTab($search, $status, $sort),
            'queue' => $this->buildQueueTab($search, $validated['content_type'] ?? 'all'),
            'history' => $this->buildHistoryTab($validated),
            'notifications' => $this->buildNotificationsTab($search),
            default => $this->buildOverviewTab(),
        };

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'tab' => $tab,
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'data' => $payload,
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.content-moderation', [
            'admin' => $admin,
            'tab' => $tab,
            'stats' => $stats,
            'sidebarCounts' => $sidebarCounts,
            'payload' => $payload,
            'categories' => ProductCategory::query()->where('jenis', 'produk')->orderBy('nama_kategori')->get(['category_id', 'nama_kategori']),
            'umkms' => UmkmProfile::query()->orderBy('nama_usaha')->get(['umkm_profile_id', 'nama_usaha']),
            'admins' => User::query()->whereNotNull('username_admin')->orderBy('nama')->get(['user_id', 'nama', 'username_admin']),
            'filters' => [
                'q' => $search,
                'category_id' => $validated['category_id'] ?? '',
                'umkm_id' => $validated['umkm_id'] ?? '',
                'status' => $status,
                'action' => $validated['action'] ?? 'all',
                'content_type' => $validated['content_type'] ?? 'all',
                'admin_id' => $validated['admin_id'] ?? '',
                'date_from' => $validated['date_from'] ?? '',
                'date_to' => $validated['date_to'] ?? '',
                'sort' => $sort,
            ],
        ]);
    }

    public function show(string $type, int $id): JsonResponse
    {
        abort_unless(in_array($type, ['product', 'social_post'], true), 404);

        if ($type === 'product') {
            $item = Product::withTrashed()
                ->with(['category', 'umkmProfile.user', 'moderator', 'moderationLogs'])
                ->findOrFail($id);

            $statusMeta = $this->statusMeta($item->trashed() ? 'dihapus' : $item->status_moderasi);

            return response()->json([
                'type' => 'product',
                'type_label' => 'Product',
                'id' => $item->getKey(),
                'title' => $item->nama_produk,
                'description' => $item->deskripsi ?: 'Belum ada deskripsi produk.',
                'category' => $item->category?->nama_kategori ?? '—',
                'price_formatted' => 'Rp '.number_format((float) $item->harga, 0, ',', '.'),
                'image_url' => $this->resolveMediaUrl($item->foto),
                'umkm_name' => $item->umkmProfile?->nama_usaha ?? '—',
                'owner_name' => $item->umkmProfile?->user?->nama ?? '—',
                'owner_email' => $item->umkmProfile?->user?->email ?? '—',
                'created_at_label' => $this->verificationService->formatDateTime($item->created_at),
                'published_at_label' => $this->verificationService->formatDateTime($item->moderated_at ?? $item->created_at),
                'status_raw' => $item->trashed() ? 'dihapus' : $item->status_moderasi,
                'status' => $statusMeta,
                'is_deleted' => $item->trashed(),
                'catatan_moderasi' => $item->catatan_moderasi,
                'moderated_by_name' => $item->moderator?->getAdminDisplayName(),
                'history' => $item->moderationLogs->map(fn (VerificationLog $log): array => $this->formatHistoryRow($log, $item->nama_produk, $item->umkmProfile?->nama_usaha ?? '—'))->values()->all(),
            ]);
        }

        $post = SocialPost::withTrashed()
            ->with(['umkmProfile.user', 'moderator', 'moderationLogs'])
            ->findOrFail($id);

        $title = $post->judul ?: str($post->caption)->limit(60)->toString();
        $statusMeta = $this->statusMeta($post->trashed() ? 'dihapus' : $post->status_moderasi);

        return response()->json([
            'type' => 'social_post',
            'type_label' => 'Promotional Post',
            'id' => $post->getKey(),
            'title' => $title,
            'description' => $post->caption,
            'category' => 'Promotional Post',
            'price_formatted' => null,
            'image_url' => $this->resolveMediaUrl($post->media),
            'umkm_name' => $post->umkmProfile?->nama_usaha ?? '—',
            'owner_name' => $post->umkmProfile?->user?->nama ?? '—',
            'owner_email' => $post->umkmProfile?->user?->email ?? '—',
            'created_at_label' => $this->verificationService->formatDateTime($post->created_at ?? $post->tanggal_publish),
            'published_at_label' => $this->verificationService->formatDateTime($post->tanggal_publish),
            'status_raw' => $post->trashed() ? 'dihapus' : $post->status_moderasi,
            'status' => $statusMeta,
            'is_deleted' => $post->trashed(),
            'catatan_moderasi' => $post->catatan_moderasi,
            'moderated_by_name' => $post->moderator?->getAdminDisplayName(),
            'history' => $post->moderationLogs->map(fn (VerificationLog $log): array => $this->formatHistoryRow($log, $title, $post->umkmProfile?->nama_usaha ?? '—'))->values()->all(),
        ]);
    }

    public function decide(Request $request, string $type, int $id): JsonResponse
    {
        abort_unless(in_array($type, ['product', 'social_post'], true), 404);

        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in(['approve', 'under_review', 'hide', 'revision', 'delete'])],
            'reason' => ['required_if:decision,hide,revision,delete', 'nullable', 'string', 'min:5', 'max:2000'],
        ], [
            'reason.required_if' => 'Alasan moderasi wajib diisi untuk menyembunyikan, meminta revisi, atau menghapus konten.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        /** @var User $admin */
        $admin = auth()->user();
        $reason = isset($validated['reason']) ? trim($validated['reason']) : null;

        $spec = match ($validated['decision']) {
            'approve' => ['status' => 'disetujui', 'auditAction' => 'approved'],
            'under_review' => ['status' => 'under_review', 'auditAction' => 'under_review'],
            'hide' => ['status' => 'tersembunyi', 'auditAction' => 'hidden'],
            'revision' => ['status' => 'perlu_revisi', 'auditAction' => 'revision_requested'],
            'delete' => ['status' => 'dihapus', 'auditAction' => 'deleted'],
        };

        $result = DB::transaction(function () use ($type, $id, $validated, $spec, $reason, $admin): array {
            $modelClass = $type === 'product' ? Product::class : SocialPost::class;
            $locked = $modelClass::query()->with('umkmProfile')->whereKey($id)->lockForUpdate()->first();

            if ($locked === null) {
                return ['conflict' => true, 'message' => 'Konten tidak ditemukan atau sudah dihapus.'];
            }

            $previousStatus = (string) $locked->status_moderasi;
            $contentTitle = $type === 'product'
                ? $locked->nama_produk
                : ($locked->judul ?: str($locked->caption)->limit(60)->toString());

            $updatePayload = [
                'status_moderasi' => $spec['status'],
                'moderated_at' => now(),
                'moderated_by' => $admin->getKey(),
                'catatan_moderasi' => in_array($validated['decision'], ['approve', 'under_review'], true) ? null : $reason,
            ];

            if ($type === 'product') {
                if ($validated['decision'] === 'approve') {
                    $updatePayload['status_produk'] = 'aktif';
                } elseif (in_array($validated['decision'], ['hide', 'delete'], true)) {
                    $updatePayload['status_produk'] = 'nonaktif';
                }
            }

            $locked->forceFill($updatePayload)->save();

            if ($validated['decision'] === 'delete') {
                $locked->delete();
            }

            $targetUserId = (int) ($locked->umkmProfile?->user_id ?? 0);

            [$notifTitle, $notifBody] = match ($validated['decision']) {
                'approve' => ['Konten disetujui', "\"{$contentTitle}\" telah disetujui oleh Admin dan tampil di platform."],
                'under_review' => ['Konten sedang ditinjau', "\"{$contentTitle}\" sedang dalam proses peninjauan oleh Admin."],
                'hide' => ['Konten disembunyikan', "\"{$contentTitle}\" disembunyikan dari publik. Alasan: {$reason}"],
                'revision' => ['Konten memerlukan perbaikan', "Admin meminta revisi pada \"{$contentTitle}\". Catatan: {$reason}"],
                'delete' => ['Konten dihapus oleh Admin', "\"{$contentTitle}\" dihapus dari platform karena pelanggaran ketentuan. Alasan: {$reason}"],
            };

            if ($targetUserId > 0) {
                $this->verificationService->recordDecisionAudit(
                    verifiableType: $type,
                    verifiableId: (int) $locked->getKey(),
                    targetUserId: $targetUserId,
                    admin: $admin,
                    action: $spec['auditAction'],
                    previousStatus: $previousStatus,
                    newStatus: $spec['status'],
                    reason: $reason,
                    notificationType: 'moderasi',
                    notificationTitle: $notifTitle,
                    notificationBody: $notifBody,
                );
            }

            return [
                'conflict' => false,
                'title' => $contentTitle,
                'status' => $this->statusMeta($spec['status']),
            ];
        });

        if ($result['conflict']) {
            return response()->json(['message' => $result['message']], 409);
        }

        return response()->json([
            'message' => "Tindakan moderasi untuk \"{$result['title']}\" berhasil disimpan.",
            'status' => $result['status'],
            'stats' => $this->computeStats(),
            'sidebar_counts' => $this->verificationService->sidebarCounts(),
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function computeStats(): array
    {
        $publishedProducts = Product::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['disetujui', 'approved'])->count();
        $promotionalPosts = SocialPost::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['disetujui', 'approved'])->count();
        $pendingReview = Product::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])->count()
            + SocialPost::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])->count();
        $underReview = Product::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['under_review', 'ditinjau'])->count()
            + SocialPost::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['under_review', 'ditinjau'])->count();
        $hiddenContent = Product::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['hidden', 'tersembunyi'])->count()
            + SocialPost::query()->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['hidden', 'tersembunyi'])->count();
        $deletedContent = Product::onlyTrashed()->count() + SocialPost::onlyTrashed()->count();

        return [
            'published_products' => $publishedProducts,
            'published_products_formatted' => number_format($publishedProducts, 0, ',', '.'),
            'promotional_posts' => $promotionalPosts,
            'promotional_posts_formatted' => number_format($promotionalPosts, 0, ',', '.'),
            'pending_review' => $pendingReview,
            'pending_review_formatted' => number_format($pendingReview, 0, ',', '.'),
            'under_review' => $underReview,
            'under_review_formatted' => number_format($underReview, 0, ',', '.'),
            'hidden_content' => $hiddenContent,
            'hidden_content_formatted' => number_format($hiddenContent, 0, ',', '.'),
            'deleted_content' => $deletedContent,
            'deleted_content_formatted' => number_format($deletedContent, 0, ',', '.'),
            'queue_total' => $pendingReview + $underReview,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOverviewTab(): array
    {
        $priorityProducts = Product::query()
            ->with(['umkmProfile'])
            ->whereRaw('LOWER(status_moderasi) IN (?, ?, ?, ?)', ['pending', 'menunggu', 'under_review', 'ditinjau'])
            ->orderByDesc('product_id')
            ->limit(4)
            ->get()
            ->map(fn (Product $p): array => [
                'type' => 'product',
                'type_label' => 'Product',
                'id' => $p->getKey(),
                'title' => $p->nama_produk,
                'umkm_name' => $p->umkmProfile?->nama_usaha ?? '—',
                'image_url' => $this->resolveMediaUrl($p->foto),
                'status' => $this->statusMeta($p->status_moderasi),
            ]);

        $priorityPosts = SocialPost::query()
            ->with(['umkmProfile'])
            ->whereRaw('LOWER(status_moderasi) IN (?, ?, ?, ?)', ['pending', 'menunggu', 'under_review', 'ditinjau'])
            ->orderByDesc('post_id')
            ->limit(4)
            ->get()
            ->map(fn (SocialPost $post): array => [
                'type' => 'social_post',
                'type_label' => 'Promotional Post',
                'id' => $post->getKey(),
                'title' => $post->judul ?: str($post->caption)->limit(50)->toString(),
                'umkm_name' => $post->umkmProfile?->nama_usaha ?? '—',
                'image_url' => $this->resolveMediaUrl($post->media),
                'status' => $this->statusMeta($post->status_moderasi),
            ]);

        $reviewPriority = $priorityProducts->concat($priorityPosts)->take(6)->values()->all();

        $enforcementLogs = VerificationLog::query()
            ->whereIn('verifiable_type', ['product', 'social_post'])
            ->whereIn('action', ['hidden', 'deleted', 'revision_requested'])
            ->latest('decided_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return [
            'review_priority' => $reviewPriority,
            'recent_enforcement' => $this->hydrateHistoryRows($enforcementLogs),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildProductsTab(Request $request, string $search, ?int $categoryId, ?int $umkmId, string $status, string $sort): array
    {
        $query = Product::query()->with(['category', 'umkmProfile']);

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('nama_produk', 'like', "%{$search}%")
                    ->orWhereHas('umkmProfile', fn (Builder $u) => $u->where('nama_usaha', 'like', "%{$search}%"));
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($umkmId) {
            $query->where('umkm_profile_id', $umkmId);
        }

        if ($status !== 'all') {
            $aliases = $this->statusAliases($status);
            $placeholders = implode(', ', array_fill(0, count($aliases), '?'));
            $query->whereRaw("LOWER(status_moderasi) IN ({$placeholders})", $aliases);
        }

        match ($sort) {
            'oldest' => $query->orderBy('product_id'),
            'name_asc' => $query->orderBy('nama_produk'),
            default => $query->orderByDesc('product_id'),
        };

        $products = $query->paginate(10)->withQueryString();

        return [
            'rows' => collect($products->items())->map(fn (Product $p): array => [
                'type' => 'product',
                'id' => $p->getKey(),
                'title' => $p->nama_produk,
                'umkm_name' => $p->umkmProfile?->nama_usaha ?? '—',
                'category_name' => $p->category?->nama_kategori ?? '—',
                'price_formatted' => 'Rp '.number_format((float) $p->harga, 0, ',', '.'),
                'image_url' => $this->resolveMediaUrl($p->foto),
                'published_at_label' => $this->verificationService->formatDate($p->moderated_at ?? $p->created_at),
                'status' => $this->statusMeta($p->status_moderasi),
            ])->values()->all(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
                'links_html' => $products->links()->toHtml(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPromotionsTab(string $search, string $status, string $sort): array
    {
        $query = SocialPost::query()->with(['umkmProfile']);

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('judul', 'like', "%{$search}%")
                    ->orWhere('caption', 'like', "%{$search}%")
                    ->orWhereHas('umkmProfile', fn (Builder $u) => $u->where('nama_usaha', 'like', "%{$search}%"));
            });
        }

        if ($status !== 'all') {
            $aliases = $this->statusAliases($status);
            $placeholders = implode(', ', array_fill(0, count($aliases), '?'));
            $query->whereRaw("LOWER(status_moderasi) IN ({$placeholders})", $aliases);
        }

        match ($sort) {
            'oldest' => $query->orderBy('tanggal_publish'),
            'name_asc' => $query->orderBy('judul')->orderBy('caption'),
            default => $query->orderByDesc('tanggal_publish')->orderByDesc('post_id'),
        };

        $posts = $query->paginate(10)->withQueryString();

        return [
            'rows' => collect($posts->items())->map(fn (SocialPost $post): array => [
                'type' => 'social_post',
                'id' => $post->getKey(),
                'title' => $post->judul ?: str($post->caption)->limit(50)->toString(),
                'caption' => str($post->caption)->limit(90)->toString(),
                'umkm_name' => $post->umkmProfile?->nama_usaha ?? '—',
                'image_url' => $this->resolveMediaUrl($post->media),
                'published_at_label' => $this->verificationService->formatDate($post->tanggal_publish),
                'status' => $this->statusMeta($post->status_moderasi),
            ])->values()->all(),
            'pagination' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'total' => $posts->total(),
                'links_html' => $posts->links()->toHtml(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQueueTab(string $search, string $contentType): array
    {
        $queueStatuses = ['pending', 'menunggu', 'under_review', 'ditinjau', 'perlu_revisi', 'revision_required'];
        $items = collect();

        if ($contentType === 'all' || $contentType === 'product') {
            $products = Product::query()
                ->with(['umkmProfile', 'category'])
                ->whereRaw('LOWER(status_moderasi) IN (?, ?, ?, ?, ?, ?)', $queueStatuses)
                ->when($search !== '', fn (Builder $q) => $q->where('nama_produk', 'like', "%{$search}%"))
                ->orderByDesc('product_id')
                ->limit(30)
                ->get()
                ->map(fn (Product $p): array => [
                    'type' => 'product',
                    'type_label' => 'Product',
                    'id' => $p->getKey(),
                    'title' => $p->nama_produk,
                    'umkm_name' => $p->umkmProfile?->nama_usaha ?? '—',
                    'category' => $p->category?->nama_kategori ?? '—',
                    'image_url' => $this->resolveMediaUrl($p->foto),
                    'submitted_at_label' => $this->verificationService->formatDateTime($p->created_at),
                    'status' => $this->statusMeta($p->status_moderasi),
                ]);
            $items = $items->concat($products);
        }

        if ($contentType === 'all' || $contentType === 'social_post') {
            $posts = SocialPost::query()
                ->with(['umkmProfile'])
                ->whereRaw('LOWER(status_moderasi) IN (?, ?, ?, ?, ?, ?)', $queueStatuses)
                ->when($search !== '', fn (Builder $q) => $q->where('caption', 'like', "%{$search}%")->orWhere('judul', 'like', "%{$search}%"))
                ->orderByDesc('post_id')
                ->limit(30)
                ->get()
                ->map(fn (SocialPost $post): array => [
                    'type' => 'social_post',
                    'type_label' => 'Promotional Post',
                    'id' => $post->getKey(),
                    'title' => $post->judul ?: str($post->caption)->limit(50)->toString(),
                    'umkm_name' => $post->umkmProfile?->nama_usaha ?? '—',
                    'category' => 'Promotional Post',
                    'image_url' => $this->resolveMediaUrl($post->media),
                    'submitted_at_label' => $this->verificationService->formatDateTime($post->tanggal_publish),
                    'status' => $this->statusMeta($post->status_moderasi),
                ]);
            $items = $items->concat($posts);
        }

        return [
            'rows' => $items->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function buildHistoryTab(array $validated): array
    {
        $query = VerificationLog::query()
            ->whereIn('verifiable_type', ['product', 'social_post'])
            ->latest('decided_at')
            ->latest('id');

        if (($validated['action'] ?? 'all') !== 'all') {
            $query->where('action', $validated['action']);
        }

        if (($validated['content_type'] ?? 'all') !== 'all') {
            $query->where('verifiable_type', $validated['content_type']);
        }

        if (! empty($validated['admin_id'])) {
            $query->where('admin_id', (int) $validated['admin_id']);
        }

        if (! empty($validated['date_from'])) {
            $query->where('decided_at', '>=', Carbon::parse($validated['date_from'])->startOfDay());
        }

        if (! empty($validated['date_to'])) {
            $query->where('decided_at', '<=', Carbon::parse($validated['date_to'])->endOfDay());
        }

        $logs = $query->paginate(15)->withQueryString();

        return [
            'rows' => $this->hydrateHistoryRows($logs->getCollection()),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
                'links_html' => $logs->links()->toHtml(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNotificationsTab(string $search): array
    {
        $query = UserNotification::query()
            ->with(['user.umkmProfile'])
            ->where('jenis', 'moderasi')
            ->latest('waktu')
            ->latest('notification_id');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('judul', 'like', "%{$search}%")
                    ->orWhere('isi', 'like', "%{$search}%");
            });
        }

        $notifications = $query->paginate(15)->withQueryString();

        return [
            'rows' => collect($notifications->items())->map(fn (UserNotification $n): array => [
                'id' => $n->getKey(),
                'judul' => $n->judul,
                'isi' => $n->isi,
                'umkm_name' => $n->user?->umkmProfile?->nama_usaha ?? $n->user?->nama ?? '—',
                'status_baca' => $n->status_baca ? 'Dibaca' : 'Belum Dibaca',
                'waktu_label' => $this->verificationService->formatDateTime($n->waktu),
            ])->values()->all(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
                'links_html' => $notifications->links()->toHtml(),
            ],
        ];
    }

    /**
     * @param  Collection<int, VerificationLog>  $logs
     * @return list<array<string, mixed>>
     */
    private function hydrateHistoryRows($logs): array
    {
        if ($logs->isEmpty()) {
            return [];
        }

        $productIds = $logs->where('verifiable_type', 'product')->pluck('verifiable_id')->unique()->all();
        $postIds = $logs->where('verifiable_type', 'social_post')->pluck('verifiable_id')->unique()->all();

        $products = $productIds
            ? Product::withTrashed()->with('umkmProfile')->whereIn('product_id', $productIds)->get()->keyBy('product_id')
            : collect();

        $posts = $postIds
            ? SocialPost::withTrashed()->with('umkmProfile')->whereIn('post_id', $postIds)->get()->keyBy('post_id')
            : collect();

        return $logs->map(function (VerificationLog $log) use ($products, $posts): array {
            if ($log->verifiable_type === 'product') {
                $item = $products->get($log->verifiable_id);
                $title = $item?->nama_produk ?? "Produk #{$log->verifiable_id}";
                $umkm = $item?->umkmProfile?->nama_usaha ?? '—';
            } else {
                $item = $posts->get($log->verifiable_id);
                $title = $item ? ($item->judul ?: str($item->caption)->limit(50)->toString()) : "Promosi #{$log->verifiable_id}";
                $umkm = $item?->umkmProfile?->nama_usaha ?? '—';
            }

            return $this->formatHistoryRow($log, $title, $umkm);
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHistoryRow(VerificationLog $log, string $title, string $umkmName): array
    {
        $actionMeta = match ($log->action) {
            'approved' => ['label' => 'Approved', 'badgeClass' => 'border-emerald-200 bg-emerald-50 text-emerald-700'],
            'under_review' => ['label' => 'Under Review', 'badgeClass' => 'border-orange-200 bg-orange-50 text-orange-700'],
            'hidden' => ['label' => 'Hidden', 'badgeClass' => 'border-slate-200 bg-slate-100 text-slate-700'],
            'revision_requested' => ['label' => 'Perlu Revisi', 'badgeClass' => 'border-amber-200 bg-amber-50 text-amber-700'],
            'deleted' => ['label' => 'Deleted', 'badgeClass' => 'border-rose-200 bg-rose-50 text-rose-700'],
            default => ['label' => ucfirst($log->action), 'badgeClass' => 'border-slate-200 bg-slate-50 text-slate-700'],
        };

        return [
            'id' => $log->getKey(),
            'content_type' => $log->verifiable_type === 'product' ? 'Product' : 'Promotional Post',
            'content_title' => $title,
            'umkm_name' => $umkmName,
            'action' => $log->action,
            'action_label' => $actionMeta['label'],
            'action_badge_class' => $actionMeta['badgeClass'],
            'admin_name' => $log->admin_name,
            'reason' => $log->reason,
            'decided_at_label' => $this->verificationService->formatDateTime($log->decided_at),
        ];
    }

    /**
     * @return array{key: string, label: string, badgeClass: string}
     */
    private function statusMeta(?string $status): array
    {
        return match (strtolower(trim((string) $status))) {
            'disetujui', 'approved' => ['key' => 'disetujui', 'label' => 'Published', 'badgeClass' => 'border-emerald-200 bg-emerald-50 text-emerald-700'],
            'under_review', 'ditinjau' => ['key' => 'under_review', 'label' => 'Under Review', 'badgeClass' => 'border-orange-200 bg-orange-50 text-orange-700'],
            'hidden', 'tersembunyi' => ['key' => 'tersembunyi', 'label' => 'Hidden', 'badgeClass' => 'border-slate-200 bg-slate-100 text-slate-700'],
            'perlu_revisi', 'revision_required' => ['key' => 'perlu_revisi', 'label' => 'Perlu Revisi', 'badgeClass' => 'border-amber-200 bg-amber-50 text-amber-700'],
            'ditolak', 'rejected', 'dihapus', 'deleted' => ['key' => 'dihapus', 'label' => 'Deleted', 'badgeClass' => 'border-rose-200 bg-rose-50 text-rose-700'],
            default => ['key' => 'menunggu', 'label' => 'Pending Review', 'badgeClass' => 'border-amber-200 bg-amber-50 text-amber-700'],
        };
    }

    /**
     * @return list<string>
     */
    private function statusAliases(string $status): array
    {
        return match ($status) {
            'disetujui' => ['disetujui', 'approved'],
            'under_review' => ['under_review', 'ditinjau'],
            'tersembunyi' => ['tersembunyi', 'hidden'],
            'perlu_revisi' => ['perlu_revisi', 'revision_required'],
            'ditolak' => ['ditolak', 'rejected', 'dihapus', 'deleted'],
            default => ['menunggu', 'pending'],
        };
    }

    private function resolveMediaUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}
