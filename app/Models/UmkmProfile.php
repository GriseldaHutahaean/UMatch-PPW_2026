<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class UmkmProfile extends Model
{
    protected $primaryKey = 'umkm_profile_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama_usaha',
        'kategori_usaha',
        'deskripsi',
        'alamat_usaha',
        'kontak_usaha',
        'status_verifikasi',
        'terima_investasi',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'catatan_verifikasi',
    ];

    protected $hidden = ['bank_details', 'store_settings'];

    protected function casts(): array
    {
        return [
            'bank_details' => 'encrypted:array',
            'store_settings' => 'array',
            'terima_investasi' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function isOpenForCheckout(): bool
    {
        $ops = $this->store_settings['operasional'] ?? [];
        if (($ops['status'] ?? 'Buka') !== 'Buka') {
            return false;
        }
        if (empty($ops['jam'])) {
            return true;
        }
        $local = now($ops['zona'] ?? 'Asia/Jakarta');
        $day = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$local->isoWeekday() - 1];
        $hours = $ops['jam'][$day] ?? [];

        return ! empty($hours['aktif']) && $local->format('H:i') >= $hours['buka'] && $local->format('H:i') < $hours['tutup'];
    }

    /**
     * Usaha yang sudah lolos verifikasi admin dan boleh tampil ke investor.
     */
    public function isVerified(): bool
    {
        return in_array(mb_strtolower((string) $this->status_verifikasi), ['verified', 'disetujui'], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'user_id');
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'verifiable_id', 'umkm_profile_id')
            ->where('verifiable_type', 'umkm')
            ->latest('decided_at')
            ->latest('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(UmkmDocument::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function investmentOffers(): HasMany
    {
        return $this->hasMany(InvestmentOffer::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    /**
     * Ringkasan kas pada rentang tanggal: pemasukan, pengeluaran, saldo bersih,
     * dan jumlah transaksi (rumus yang sama dengan Laporan Usaha UMKM).
     *
     * @return array{income: float, expense: float, balance: float, count: int}
     */
    public function financialSummary(Carbon $from, Carbon $to): array
    {
        $transactions = $this->financialTransactions()
            ->whereDate('tanggal', '>=', $from->toDateString())
            ->whereDate('tanggal', '<=', $to->toDateString());
        $income = (float) (clone $transactions)->where('jenis', 'pemasukan')->sum('nominal');
        $expense = (float) (clone $transactions)->where('jenis', 'pengeluaran')->sum('nominal');

        return ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense, 'count' => (clone $transactions)->count()];
    }
}
