<?php

namespace App\Http\Requests\Umkm;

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
            'berat_bersih' => ['required', 'numeric', 'min:0.0001', 'max:9999999999999.9999'],
            'satuan_berat' => ['required', Rule::in(['gr', 'kg', 'ml', 'liter'])],
            'batas_minimum' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'metode_harga' => ['required', Rule::in(['manual', 'otomatis'])],
            'strategi_harga' => ['nullable', Rule::in(['manual', 'cost_based'])],
            'status_produk' => ['required', Rule::in(['draft', 'aktif', 'nonaktif'])],
            'harga' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'target_markup' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'jumlah_produksi' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'bahan' => ['nullable', 'array', 'max:50'],
            'bahan.*.nama' => ['required_with:bahan.*.quantity,bahan.*.unit,bahan.*.unit_price', 'nullable', 'string', 'max:255'],
            'bahan.*.quantity' => ['required_with:bahan.*.nama', 'nullable', 'numeric', 'min:0.0001', 'max:9999999999999.9999'],
            'bahan.*.unit' => ['required_with:bahan.*.nama', 'nullable', Rule::in(['gr', 'kg', 'ml', 'liter', 'pcs', 'pack', 'botol', 'lainnya'])],
            'bahan.*.unit_price' => ['required_with:bahan.*.nama', 'nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'biaya_kemasan' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'biaya_tenaga_kerja' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $method = $this->input('metode_harga', 'manual');

        $this->merge([
            'status_produk' => $this->input('status_produk', 'aktif'),
            'strategi_harga' => $method === 'manual' ? 'manual' : $this->input('strategi_harga', 'cost_based'),
            'target_markup' => $this->input('target_markup', 30),
        ]);
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('metode_harga') === 'manual' && blank($this->input('harga'))) {
                $validator->errors()->add('harga', 'Harga jual wajib diisi untuk metode manual.');
            }

            if ($this->input('metode_harga') === 'otomatis') {
                if ($this->input('strategi_harga') === 'cost_based' && blank($this->input('target_markup'))) {
                    $validator->errors()->add('target_markup', 'Persentase keuntungan wajib diisi untuk strategi ini.');
                }
            }
        });
    }
}
