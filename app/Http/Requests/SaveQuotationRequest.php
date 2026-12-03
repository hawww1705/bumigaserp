<?php

namespace App\Http\Requests;

use App\Models\Quotation;
use App\Models\QuotationCostItem;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prospect_id' => ['required', 'integer', 'exists:prospects,id'],
            'judul' => ['required', 'string', 'max:180'],

            'lokasi_alamat' => ['nullable', 'string', 'max:500'],
            'lokasi_kota' => ['nullable', 'string', 'max:120'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'jarak_km' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'jarak_source' => ['nullable', Rule::in(['google', 'manual'])],
            'jarak_calculated_at' => ['nullable', 'string'],
            'route_duration_text' => ['nullable', 'string', 'max:80'],
            'route_polyline' => ['nullable', 'string'],

            'input_mode' => ['required', Rule::in([Quotation::MODE_FUEL, Quotation::MODE_CNG_DIRECT])],
            'fuel_reference_id' => ['required_if:input_mode,fuel', 'nullable', 'integer', 'exists:fuel_references,id'],
            'fuel_volume_bulan' => ['required_if:input_mode,fuel', 'nullable', 'numeric', 'gt:0'],
            'fuel_volume_detail' => ['nullable', 'string', 'max:255'],
            'fuel_harga_satuan' => ['required_if:input_mode,fuel', 'nullable', 'numeric', 'min:0'],
            'cng_m3_input' => ['required_if:input_mode,cng_direct', 'nullable', 'numeric', 'gt:0'],

            'harga_jual_rp_m3' => ['required', 'numeric', 'gt:0'],
            'kurs_usd' => ['required', 'numeric', 'gt:0'],
            'harga_beli_usd_mmbtu' => ['required', 'numeric', 'min:0'],
            'hpp_usd_mmbtu' => ['nullable', 'numeric', 'min:0'],
            'faktor_volume' => ['required', 'numeric', 'gt:0', 'max:100'],
            'faktor_harga' => ['required', 'numeric', 'gt:0', 'max:100'],

            'jam_operasi_hari' => ['required', 'numeric', 'gt:0', 'max:24'],
            'hari_operasi_bulan' => ['required', 'integer', 'min:1', 'max:31'],
            'prs_tariff_id' => ['nullable', 'integer', 'exists:prs_tariffs,id'],
            'take_or_pay_active' => ['nullable', 'boolean'],
            'take_or_pay_min_m3' => ['nullable', 'numeric', 'min:0'],

            'solar_mode' => ['required', Rule::in(['otomatis', 'manual'])],
            'solar_km_per_liter' => ['nullable', 'numeric', 'gt:0'],
            'solar_harga_liter' => ['nullable', 'numeric', 'min:0'],
            'solar_uang_makan' => ['nullable', 'numeric', 'min:0'],
            'solar_hari' => ['nullable', 'integer', 'min:0', 'max:31'],
            'solar_jumlah_unit' => ['nullable', 'numeric', 'min:0'],
            'solar_tarif_harian' => ['nullable', 'numeric', 'min:0'],

            'catatan_marketing' => ['nullable', 'string', 'max:2000'],
            'submit_after_save' => ['nullable', 'boolean'],

            'cost_items' => ['nullable', 'array'],
            'cost_items.*.kategori' => ['required_with:cost_items', 'string', Rule::in(array_keys(QuotationCostItem::CATEGORIES))],
            'cost_items.*.nama' => ['required_with:cost_items', 'string', 'max:180'],
            'cost_items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'cost_items.*.tarif' => ['nullable', 'numeric', 'min:0'],
            'cost_items.*.basis' => ['required_with:cost_items', 'string', Rule::in(array_keys(QuotationCostItem::BASES))],
            'cost_items.*.total' => ['nullable', 'numeric', 'min:0'],
            'cost_items.*.is_manual_override' => ['nullable', 'boolean'],
            'cost_items.*.penerima_fee' => ['nullable', 'string', 'max:120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $allowOverride = (bool) Setting::getValue('allow_per_quotation_factor_override', true);

        $merge = [
            'hpp_usd_mmbtu' => $this->input('hpp_usd_mmbtu') !== null && $this->input('hpp_usd_mmbtu') !== ''
                ? $this->input('hpp_usd_mmbtu') : 0,
            'jarak_km' => $this->input('jarak_km') !== null && $this->input('jarak_km') !== ''
                ? $this->input('jarak_km') : 0,
            'take_or_pay_active' => $this->boolean('take_or_pay_active'),
            'submit_after_save' => $this->boolean('submit_after_save'),
            'hari_operasi_bulan' => $this->input('hari_operasi_bulan') ?: (int) Setting::getValue('default_hari_operasi', 30),
            'solar_mode' => $this->input('solar_mode') ?: 'manual',
            'solar_km_per_liter' => $this->input('solar_km_per_liter') ?: Setting::getValue('default_km_per_liter', 5),
            'solar_harga_liter' => $this->input('solar_harga_liter') !== null && $this->input('solar_harga_liter') !== ''
                ? $this->input('solar_harga_liter') : Setting::getValue('default_harga_solar', 6800),
            'solar_uang_makan' => $this->input('solar_uang_makan') !== null && $this->input('solar_uang_makan') !== ''
                ? $this->input('solar_uang_makan') : Setting::getValue('default_uang_makan', 250000),
            'solar_hari' => $this->input('solar_hari') !== null && $this->input('solar_hari') !== ''
                ? $this->input('solar_hari') : (int) Setting::getValue('default_hari_operasi', 30),
            'solar_jumlah_unit' => $this->input('solar_jumlah_unit') !== null && $this->input('solar_jumlah_unit') !== ''
                ? $this->input('solar_jumlah_unit') : 1,
            'solar_tarif_harian' => $this->input('solar_tarif_harian') !== null && $this->input('solar_tarif_harian') !== ''
                ? $this->input('solar_tarif_harian') : 0,
        ];

        if (! $allowOverride) {
            $merge['faktor_volume'] = Setting::getValue('default_faktor_volume', 27.85);
            $merge['faktor_harga'] = Setting::getValue('default_faktor_harga', 27.85);
        }

        $this->merge($merge);
    }

    public function messages(): array
    {
        return [
            'fuel_reference_id.required_if' => 'Jenis bahan bakar saat ini wajib dipilih untuk mode perbandingan BBM.',
            'fuel_volume_bulan.required_if' => 'Volume bahan bakar per bulan wajib diisi untuk mode perbandingan BBM.',
            'fuel_harga_satuan.required_if' => 'Harga satuan bahan bakar saat ini wajib diisi.',
            'cng_m3_input.required_if' => 'Volume kebutuhan CNG (m3/bulan) wajib diisi untuk mode input langsung.',
        ];
    }
}
