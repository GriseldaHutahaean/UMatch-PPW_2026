<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\VerificationLog;
use App\Services\AdminVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryManagementController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'string', Rule::in(['all', 'produk', 'bisnis'])],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'name_asc', 'name_desc'])],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $jenis = $validated['jenis'] ?? 'all';
        $sort = $validated['sort'] ?? 'latest';

        $query = ProductCategory::query()->withCount('products');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('nama_kategori', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($jenis !== 'all') {
            $query->where('jenis', $jenis);
        }

        match ($sort) {
            'name_asc' => $query->orderBy('nama_kategori'),
            'name_desc' => $query->orderByDesc('nama_kategori'),
            default => $query->orderByDesc('updated_at')->orderByDesc('category_id'),
        };

        $categories = $query->paginate(12)->withQueryString();
        $stats = $this->computeStats();
        $sidebarCounts = $this->verificationService->sidebarCounts();
        $umkmCountsByCategory = $this->umkmUsageMap();

        $formattedRows = collect($categories->items())
            ->map(fn (ProductCategory $cat): array => $this->formatCategory($cat, $umkmCountsByCategory))
            ->values()
            ->all();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'rows' => $formattedRows,
                'pagination' => [
                    'current_page' => $categories->currentPage(),
                    'last_page' => $categories->lastPage(),
                    'total' => $categories->total(),
                    'links_html' => $categories->links()->toHtml(),
                ],
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.categories', [
            'admin' => $admin,
            'categories' => $categories,
            'formattedRows' => $formattedRows,
            'stats' => $stats,
            'sidebarCounts' => $sidebarCounts,
            'filters' => [
                'q' => $search,
                'jenis' => $jenis,
                'sort' => $sort,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'min:2', 'max:100'],
            'jenis' => ['required', 'string', Rule::in(['produk', 'bisnis'])],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'ikon' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $name = trim($validated['nama_kategori']);
        $jenis = $validated['jenis'];

        $exists = ProductCategory::query()
            ->where('jenis', $jenis)
            ->whereRaw('LOWER(nama_kategori) = ?', [strtolower($name)])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => "Kategori {$jenis} dengan nama \"{$name}\" sudah tersedia.",
            ], 422);
        }

        /** @var User $admin */
        $admin = auth()->user();

        $category = DB::transaction(function () use ($validated, $name, $jenis, $admin): ProductCategory {
            $created = ProductCategory::query()->create([
                'nama_kategori' => $name,
                'jenis' => $jenis,
                'deskripsi' => isset($validated['deskripsi']) ? trim($validated['deskripsi']) : null,
                'ikon' => isset($validated['ikon']) ? trim($validated['ikon']) : null,
                'status' => $validated['status'] ?? 'aktif',
            ]);

            VerificationLog::query()->create([
                'verifiable_type' => 'category',
                'verifiable_id' => $created->getKey(),
                'admin_id' => $admin->getKey(),
                'admin_name' => $admin->getAdminDisplayName(),
                'action' => 'created',
                'previous_status' => '-',
                'new_status' => $created->status,
                'reason' => "Menambahkan kategori {$jenis}: {$created->nama_kategori}",
                'decided_at' => now(),
            ]);

            return $created;
        });

        return response()->json([
            'message' => "Kategori \"{$category->nama_kategori}\" berhasil ditambahkan.",
            'category' => $this->formatCategory($category->loadCount('products'), $this->umkmUsageMap()),
            'stats' => $this->computeStats(),
        ], 201);
    }

    public function update(Request $request, ProductCategory $category): JsonResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'min:2', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'ikon' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $name = trim($validated['nama_kategori']);

        $duplicate = ProductCategory::query()
            ->where('jenis', $category->jenis)
            ->where('category_id', '!=', $category->getKey())
            ->whereRaw('LOWER(nama_kategori) = ?', [strtolower($name)])
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => "Kategori {$category->jenis} dengan nama \"{$name}\" sudah tersedia.",
            ], 422);
        }

        /** @var User $admin */
        $admin = auth()->user();

        $updated = DB::transaction(function () use ($category, $validated, $name, $admin): ProductCategory {
            $locked = ProductCategory::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();
            $oldName = $locked->nama_kategori;
            $oldStatus = $locked->status;

            $locked->forceFill([
                'nama_kategori' => $name,
                'deskripsi' => isset($validated['deskripsi']) ? trim($validated['deskripsi']) : null,
                'ikon' => isset($validated['ikon']) ? trim($validated['ikon']) : null,
                'status' => $validated['status'],
            ])->save();

            // Keep UMKM business category strings synchronized when a business category is renamed.
            if ($locked->jenis === 'bisnis' && strcasecmp($oldName, $name) !== 0) {
                UmkmProfile::query()
                    ->whereRaw('LOWER(kategori_usaha) = ?', [strtolower($oldName)])
                    ->update(['kategori_usaha' => $name]);
            }

            VerificationLog::query()->create([
                'verifiable_type' => 'category',
                'verifiable_id' => $locked->getKey(),
                'admin_id' => $admin->getKey(),
                'admin_name' => $admin->getAdminDisplayName(),
                'action' => 'updated',
                'previous_status' => $oldStatus,
                'new_status' => $locked->status,
                'reason' => $oldName !== $name
                    ? "Mengubah nama kategori dari \"{$oldName}\" menjadi \"{$name}\""
                    : "Memperbarui kategori \"{$name}\"",
                'decided_at' => now(),
            ]);

            return $locked->loadCount('products');
        });

        return response()->json([
            'message' => "Kategori \"{$updated->nama_kategori}\" berhasil diperbarui.",
            'category' => $this->formatCategory($updated, $this->umkmUsageMap()),
            'stats' => $this->computeStats(),
        ]);
    }

    public function destroy(Request $request, ProductCategory $category): JsonResponse
    {
        /** @var User $admin */
        $admin = auth()->user();
        $deactivateInstead = $request->boolean('deactivate_instead');

        $result = DB::transaction(function () use ($category, $admin, $deactivateInstead): array {
            $locked = ProductCategory::query()->whereKey($category->getKey())->lockForUpdate()->firstOrFail();

            $usageCount = $locked->jenis === 'bisnis'
                ? UmkmProfile::query()->whereRaw('LOWER(kategori_usaha) = ?', [strtolower($locked->nama_kategori)])->count()
                : $locked->products()->withTrashed()->count();

            $usageTarget = $locked->jenis === 'bisnis' ? 'UMKM' : 'produk';

            if ($usageCount > 0) {
                if ($deactivateInstead) {
                    $previousStatus = $locked->status;
                    $locked->forceFill(['status' => 'nonaktif'])->save();

                    VerificationLog::query()->create([
                        'verifiable_type' => 'category',
                        'verifiable_id' => $locked->getKey(),
                        'admin_id' => $admin->getKey(),
                        'admin_name' => $admin->getAdminDisplayName(),
                        'action' => 'deactivated',
                        'previous_status' => $previousStatus,
                        'new_status' => 'nonaktif',
                        'reason' => "Kategori dinonaktifkan karena masih digunakan oleh {$usageCount} {$usageTarget}.",
                        'decided_at' => now(),
                    ]);

                    return [
                        'blocked' => false,
                        'deactivated' => true,
                        'message' => "Kategori \"{$locked->nama_kategori}\" dinonaktifkan tanpa memutus relasi {$usageCount} {$usageTarget}.",
                    ];
                }

                return [
                    'blocked' => true,
                    'usage_count' => $usageCount,
                    'message' => "Kategori \"{$locked->nama_kategori}\" tidak dapat dihapus karena masih digunakan oleh {$usageCount} {$usageTarget}. Anda dapat menonaktifkannya sebagai gantinya.",
                ];
            }

            $categoryName = $locked->nama_kategori;
            $categoryId = $locked->getKey();
            $previousStatus = $locked->status;

            $locked->delete();

            VerificationLog::query()->create([
                'verifiable_type' => 'category',
                'verifiable_id' => $categoryId,
                'admin_id' => $admin->getKey(),
                'admin_name' => $admin->getAdminDisplayName(),
                'action' => 'deleted',
                'previous_status' => $previousStatus,
                'new_status' => 'deleted',
                'reason' => "Menghapus kategori \"{$categoryName}\" (0 relasi aktif).",
                'decided_at' => now(),
            ]);

            return [
                'blocked' => false,
                'deactivated' => false,
                'message' => "Kategori \"{$categoryName}\" berhasil dihapus.",
            ];
        });

        if ($result['blocked']) {
            return response()->json([
                'message' => $result['message'],
                'usage_count' => $result['usage_count'],
                'can_deactivate' => true,
            ], 409);
        }

        return response()->json([
            'message' => $result['message'],
            'deactivated' => $result['deactivated'],
            'stats' => $this->computeStats(),
        ]);
    }

    /**
     * @return array{product_categories_count: int, business_categories_count: int}
     */
    private function computeStats(): array
    {
        return [
            'product_categories_count' => ProductCategory::query()->where('jenis', 'produk')->count(),
            'business_categories_count' => ProductCategory::query()->where('jenis', 'bisnis')->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function umkmUsageMap(): array
    {
        return UmkmProfile::query()
            ->selectRaw('LOWER(kategori_usaha) as kategori_key, COUNT(*) as total')
            ->groupBy('kategori_key')
            ->pluck('total', 'kategori_key')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * @param  array<string, int>  $umkmCountsByCategory
     * @return array<string, mixed>
     */
    private function formatCategory(ProductCategory $category, array $umkmCountsByCategory): array
    {
        $isBisnis = $category->jenis === 'bisnis';
        $usageCount = $isBisnis
            ? ($umkmCountsByCategory[strtolower($category->nama_kategori)] ?? 0)
            : (int) ($category->products_count ?? 0);

        $usageLabel = $isBisnis
            ? number_format($usageCount, 0, ',', '.').' UMKM'
            : number_format($usageCount, 0, ',', '.').' produk';

        return [
            'id' => $category->getKey(),
            'nama_kategori' => $category->nama_kategori,
            'jenis' => $category->jenis,
            'jenis_label' => $isBisnis ? 'Bisnis' : 'Produk',
            'deskripsi' => $category->deskripsi,
            'ikon' => $category->ikon,
            'status' => $category->status,
            'status_label' => $category->status === 'nonaktif' ? 'Nonaktif' : 'Aktif',
            'usage_count' => $usageCount,
            'usage_label' => $usageLabel,
            'updated_at_label' => $this->verificationService->formatDate($category->updated_at ?? $category->created_at),
        ];
    }
}
