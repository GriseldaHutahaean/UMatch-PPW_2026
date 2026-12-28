<?php

namespace App\Http\Requests\Investor;

/**
 * Isian "Ubah tawaran" di Tawaran Saya. Aturan isian sama dengan saat
 * mengirim tawaran; status tawaran diperiksa di InvestorOfferController.
 */
class UpdateInvestmentOfferRequest extends StoreInvestmentOfferRequest
{
    /**
     * Kembali ke daftar tawaran agar pesan galat langsung terlihat.
     */
    protected function getRedirectUrl(): string
    {
        return route('investor.offers');
    }
}
