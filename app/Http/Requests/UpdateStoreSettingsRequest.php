<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->umkmProfile !== null && $this->user()->can('manage-store', $this->user()->umkmProfile);
    }

    public function rules(): array
    {
        $short = ['nullable', 'string', 'max:255'];
        $long = ['nullable', 'string', 'max:2000'];

        return match ($this->route('section')) {
            'info' => [
                'nama_usaha' => 'required|string|max:255', 'kategori_usaha' => 'required|string|max:255',
                'deskripsi' => 'nullable|string|max:5000', 'kontak_usaha' => 'nullable|regex:/^(?=(?:\D*\d){7,15}\D*$)\+?[0-9 ()-]{7,22}$/',
                'tahun' => 'nullable|integer|min:1800|max:'.date('Y'), 'skala' => 'nullable|in:Mikro,Kecil,Menengah',
                'email' => 'nullable|email|max:255', 'instagram' => 'nullable|regex:/^@?[a-zA-Z0-9_.]{1,30}$/', 'website' => 'nullable|url:http,https|max:500',
                'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', 'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
                'hapus_logo' => 'sometimes|boolean', 'hapus_banner' => 'sometimes|boolean',
            ],
            'alamat' => ['provinsi' => $short, 'kota' => $short, 'kecamatan' => $short, 'kelurahan' => $short, 'kode_pos' => 'nullable|digits:5', 'alamat_usaha' => $long, 'patokan' => $short, 'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180', 'maps' => 'nullable|url:https|max:500', 'pickup_sama' => 'required|boolean', 'pickup' => 'nullable|required_if:pickup_sama,0|string|max:2000', 'lokasi_publik' => 'required|boolean'],
            'operasional' => ['status' => 'required|in:Buka,Tutup,Libur', 'zona' => 'required|in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura', 'pemenuhan' => 'required|in:delivery,pickup,keduanya', 'minimum' => 'required|integer|min:0|max:999999999', 'ongkir' => 'required|integer|min:0|max:999999999', 'estimasi' => $short, 'jangkauan' => $short, 'pembatalan' => $long, 'pengembalian' => $long, 'jam' => 'required|array:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu|size:7', 'jam.*' => 'array:aktif,buka,tutup', 'jam.*.aktif' => 'required|boolean', 'jam.*.buka' => 'required_if:jam.*.aktif,1|nullable|date_format:H:i', 'jam.*.tutup' => 'required_if:jam.*.aktif,1|nullable|date_format:H:i|after:jam.*.buka'],
            'pembayaran' => ['bank' => 'nullable|required_with:nomor,pemilik|string|max:100', 'nomor' => 'nullable|required_with:bank,pemilik|digits_between:5,30', 'pemilik' => 'nullable|required_with:bank,nomor|string|max:255', 'dipahami' => 'sometimes|accepted'],
            'kyc' => ['jenis_dokumen' => ['required', Rule::in(['NIB', 'NPWP', 'Identitas', 'Sertifikat halal', 'PIRT/BPOM', 'Tempat usaha', 'Dokumen usaha'])], 'dokumen' => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120'],
            default => abort(404),
        };
    }
}
