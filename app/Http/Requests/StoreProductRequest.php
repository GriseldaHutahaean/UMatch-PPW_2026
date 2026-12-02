<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $profile = $this->user()?->umkmProfile;
        $product = $this->route('product');

        return $profile !== null
            && $this->user()?->hasRole('umkm')
            && (! $product instanceof Product || $product->umkm_profile_id === $profile->getKey());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nama_produk' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('product_categories', 'category_id')],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'jumlah_stok' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'satuan' => ['required', Rule::in(['pcs', 'pack', 'kg', 'botol', 'lainnya'])],
            'batas_minimum' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'metode_harga' => ['required', Rule::in(['manual', 'otomatis'])],
            'status_produk' => ['required', Rule::in(['draft', 'aktif', 'nonaktif'])],
            'harga' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'target_margin' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'jumlah_produksi' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'bahan' => ['nullable', 'array', 'max:50'],
            'bahan.*.nama' => ['required_with:bahan.*.biaya', 'nullable', 'string', 'max:255'],
            'bahan.*.biaya' => ['required_with:bahan.*.nama', 'nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'biaya_kemasan' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'biaya_tenaga_kerja' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['status_produk' => $this->input('status_produk', 'aktif')]);
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('metode_harga') === 'manual' && blank($this->input('harga'))) {
                $validator->errors()->add('harga', 'Harga jual wajib diisi untuk metode manual.');
            }

            if ($this->input('metode_harga') === 'otomatis') {
                foreach (['target_margin', 'jumlah_produksi'] as $field) {
                    if (blank($this->input($field))) {
                        $validator->errors()->add($field, 'Kolom ini wajib diisi untuk kalkulasi otomatis.');
                    }
                }
            }
        });
    }
}
