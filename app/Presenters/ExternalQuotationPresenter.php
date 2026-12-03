<?php

namespace App\Presenters;

use App\Models\Quotation;
use App\Models\Setting;

/**
 * Membentuk DTO data EKSTERNAL (untuk klien/vendor) di server secara ketat.
 * TIDAK PERNAH menyertakan harga beli gas, HPP, rincian biaya internal, margin kotor,
 * untung bersih, margin %, ataupun break-even.
 */
class ExternalQuotationPresenter
{
    public function present(Quotation $quotation): array
    {
        $quotation->loadMissing(['prospect', 'fuelReference']);

        $isApproved = $quotation->status === Quotation::STATUS_DISETUJUI && $quotation->is_price_final;
        $hasFuelComparison = $quotation->input_mode === Quotation::MODE_FUEL
            && $quotation->calc_biaya_bbm_sekarang_bulan !== null;

        $penghematanBulan = $hasFuelComparison ? (float) $quotation->calc_penghematan_klien_bulan : null;
        $penghematanPersen = $hasFuelComparison ? (float) $quotation->calc_penghematan_klien_persen : null;

        return [
            'company' => Setting::companyProfile(),
            'document' => [
                'id' => $quotation->id,
                'nomor' => $quotation->nomor,
                'version_code' => $quotation->versionCode(),
                'judul' => $quotation->judul,
                'tanggal' => tgl_id($quotation->approved_at ?? $quotation->submitted_at ?? $quotation->created_at),
                'status_label' => $quotation->statusLabel(),
                'is_approved' => $isApproved,
                'is_price_temporary' => ! $isApproved,
                'watermark_text' => $isApproved ? null : 'DRAFT — BELUM DISETUJUI',
                'price_badge_text' => $isApproved ? 'HARGA DISETUJUI' : 'HARGA SEMENTARA',
            ],
            'client' => [
                'nama' => $quotation->prospect?->nama ?? '-',
                'bidang_usaha' => $quotation->prospect?->bidang_usaha ?? '-',
                'alamat' => $quotation->lokasi_alamat ?: ($quotation->prospect?->alamat ?? '-'),
                'kota' => $quotation->lokasi_kota ?: ($quotation->prospect?->kota ?? '-'),
                'kontak_pic' => $quotation->prospect?->kontak_pic ?? '-',
                'no_wa' => $quotation->prospect?->no_wa ?? '-',
            ],
            'usage' => [
                'input_mode' => $quotation->input_mode,
                'mmbtu_bulan' => (float) $quotation->calc_mmbtu_bulan,
                'm3_bulan' => (float) $quotation->calc_m3_bulan,
                'has_fuel_comparison' => $hasFuelComparison,
                'current_fuel_name' => $quotation->fuelReference?->nama,
                'current_fuel_unit' => $quotation->fuelReference?->satuan,
                'current_fuel_volume' => $hasFuelComparison ? (float) $quotation->fuel_volume_bulan : null,
                'current_fuel_volume_detail' => $quotation->fuel_volume_detail,
                'current_fuel_unit_price' => $hasFuelComparison ? (float) $quotation->fuel_harga_satuan : null,
                'current_fuel_total_bulan' => $hasFuelComparison ? (float) $quotation->calc_biaya_bbm_sekarang_bulan : null,
            ],
            'cng_offer' => [
                'kurs_usd' => (float) $quotation->kurs_usd,
                'harga_jual_usd_mmbtu' => (float) $quotation->calc_harga_jual_usd_mmbtu,
                'harga_jual_rp_mmbtu' => (float) $quotation->calc_harga_jual_rp_mmbtu,
                'harga_jual_rp_m3' => (float) $quotation->harga_jual_rp_m3,
                'biaya_cng_bulan' => (float) $quotation->calc_biaya_cng_klien_bulan,
                'tax_note' => Setting::getValue('ppn_enabled', false) ? 'Termasuk PPN' : 'Belum termasuk PPN',
            ],
            'client_savings' => [
                'available' => $hasFuelComparison,
                'per_bulan' => $penghematanBulan,
                'per_tahun' => $penghematanBulan !== null ? $penghematanBulan * 12 : null,
                'persen' => $penghematanPersen,
                'is_negative' => $penghematanBulan !== null && $penghematanBulan < 0,
            ],
        ];
    }
}
