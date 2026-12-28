<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\InvestmentOffer;
use App\Models\UmkmProfile;
use App\Services\Investor\InvestmentPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvestorDashboardController extends Controller
{
    /**
     * Dashboard Investor: profil risiko dan tiga tawaran investasi terbaru
     * milik investor yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->investorProfile;

        return view('investor.dashboard', [
            'user' => $user,
            'riskProfile' => $profile?->tingkat_risiko,
            'today' => now()->locale('id')->translatedFormat('l, d M Y'),
            'offers' => InvestmentOffer::query()
                ->with('umkmProfile')
                ->whereRelation('investorProfile', 'user_id', $user->getKey())
                ->latest('tanggal_pengajuan')
                ->latest('offer_id')
                ->limit(3)
                ->get(),
            'menus' => [
                ['label' => 'Jelajahi UMKM', 'icon' => 'search', 'iconClass' => 'bg-[#EAF1FA] text-[#1E4E8C]', 'route' => 'investor.explore'],
                ['label' => 'Portofolio', 'icon' => 'briefcase', 'iconClass' => 'bg-[#E6F7F4] text-[#00A88F]', 'route' => 'investor.portfolio'],
                ['label' => 'Tawaran Saya', 'icon' => 'file-text', 'iconClass' => 'bg-[#FFFBEB] text-[#F59E0B]', 'route' => 'investor.offers'],
                ['label' => 'Bantuan', 'icon' => 'help-circle', 'iconClass' => 'bg-[#FFF1EB] text-[#FF7043]', 'route' => 'investor.help'],
            ],
        ]);
    }

    /**
     * Penelusuran UMKM yang membuka pendanaan, dengan pencarian nama/lokasi,
     * filter kategori usaha, dan omzet bulan berjalan dari pencatatan keuangan UMKM.
     */
    public function explore(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:255'],
        ]);

        $search = $validated['q'] ?? null;
        $category = $validated['kategori'] ?? null;

        $storeQuery = UmkmProfile::query()->where('terima_investasi', true);

        $umkms = (clone $storeQuery)->with('user')
            ->when($search, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $query->where('nama_usaha', 'like', "%{$search}%")
                    ->orWhere(fn (Builder $location) => $location->where('store_settings->alamat->lokasi_publik', '1')->where('store_settings->alamat->kota', 'like', "%{$search}%"));
            }))
            ->when($category, fn (Builder $query, string $category) => $query->where('kategori_usaha', $category))
            ->withSum(['financialTransactions as monthly_revenue' => fn (Builder $query) => $query
                ->where('jenis', 'pemasukan')
                ->whereDate('tanggal', '>=', now()->startOfMonth())
                ->whereDate('tanggal', '<=', now()->endOfMonth())], 'nominal')
            ->orderByDesc('terima_investasi')
            ->orderBy('nama_usaha')
            ->get();

        return view('investor.explore', [
            'umkms' => $umkms,
            'categories' => $storeQuery->distinct()->orderBy('kategori_usaha')->pluck('kategori_usaha'),
            'search' => $search,
            'category' => $category,
        ]);
    }

    /**
     * Daftar tawaran investasi milik investor yang sedang login, dengan filter status.
     */
    public function offers(Request $request, InvestmentPaymentService $payments): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(InvestmentOffer::STATUSES))],
        ]);

        $status = $validated['status'] ?? null;

        $allOffers = InvestmentOffer::query()
            ->with('umkmProfile.acceptedOffers', 'umkmProfile.user', 'investment', 'payments')
            ->whereRelation('investorProfile', 'user_id', $request->user()->getKey())
            ->latest('tanggal_pengajuan')
            ->get();

        return view('investor.offers', [
            'offers' => $status ? $allOffers->where('status_penawaran', $status) : $allOffers,
            'totalOffers' => $allOffers->count(),
            'statusCounts' => $allOffers->countBy('status_penawaran'),
            'status' => $status,
            'paymentMode' => $payments->mode(),
        ]);
    }

    /**
     * Pusat Bantuan: FAQ untuk investor, dikelompokkan per kategori, beserta kontak resmi.
     */
    public function help(): View
    {
        return view('investor.help', [
            'faqGroups' => Faq::query()
                ->forRole('investor')
                ->orderBy('kategori')
                ->orderBy('faq_id')
                ->get()
                ->groupBy('kategori'),
            'supportEmail' => config('umatch.support_email'),
        ]);
    }
}
