<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Contracts\View\View;

/**
 * Pusat Bantuan publik, bisa dibuka tanpa login, misalnya oleh pengguna yang
 * akunnya diblokir atau dinonaktifkan. Hanya memuat FAQ umum (tanpa target peran).
 */
class PublicHelpController extends Controller
{
    public function __invoke(): View
    {
        return view('help.public', [
            'faqGroups' => Faq::query()
                ->whereNull('target_role')
                ->orderBy('kategori')
                ->orderBy('faq_id')
                ->get()
                ->groupBy('kategori'),
            'supportEmail' => config('umatch.support_email'),
        ]);
    }
}
