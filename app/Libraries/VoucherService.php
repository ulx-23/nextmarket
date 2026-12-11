<?php

namespace App\Libraries;

class VoucherService
{
    /**
     * Validates a voucher code on the backend against scope, dates, quota, per-user limit, and minimum purchase.
     *
     * @return array{valid: bool, message: string, voucher?: array<string, mixed>, discount_amount?: float, is_free_shipping?: bool}
     */
    public static function validateAndCalculate(
        string $code,
        int $userId,
        float $eligibleSubtotal,
        float $shippingTotal = 0.0,
        ?int $storeId = null
    ): array {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return ['valid' => false, 'message' => 'Kode voucher kosong.'];
        }

        $db      = \Config\Database::connect();
        $voucher = $db->table('vouchers')->where('code', $cleanCode)->get()->getRowArray();

        if (! $voucher || (int) $voucher['is_active'] !== 1) {
            return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan atau tidak aktif.'];
        }

        $now = time();
        if (strtotime($voucher['start_at']) > $now) {
            return ['valid' => false, 'message' => 'Promo voucher ini belum dimulai.'];
        }
        if (strtotime($voucher['end_at']) < $now) {
            return ['valid' => false, 'message' => 'Masa berlaku voucher telah berakhir.'];
        }

        if ((int) $voucher['used_count'] >= (int) $voucher['quota']) {
            return ['valid' => false, 'message' => 'Kuota penggunaan voucher telah habis.'];
        }

        if ($voucher['scope'] === 'store') {
            if ($storeId !== null && (int) $voucher['store_id'] !== $storeId) {
                return ['valid' => false, 'message' => 'Voucher toko ini tidak berlaku untuk toko tersebut.'];
            }
        }

        $userUsed = $db->table('voucher_usages')
            ->where('voucher_id', (int) $voucher['id'])
            ->where('user_id', $userId)
            ->countAllResults();

        if ($userUsed >= (int) $voucher['per_user_limit']) {
            return ['valid' => false, 'message' => 'Anda telah mencapai batas pemakaian untuk voucher ini.'];
        }

        $minPurchase = (float) $voucher['min_purchase'];
        if ($eligibleSubtotal < $minPurchase) {
            return [
                'valid'   => false,
                'message' => 'Minimum belanja untuk voucher ini adalah ' . rupiah($minPurchase) . '.',
            ];
        }

        $discount       = 0.0;
        $isFreeShipping = false;
        $val            = (float) $voucher['discount_value'];
        $maxCap         = $voucher['max_discount'] !== null ? (float) $voucher['max_discount'] : null;

        if ($voucher['discount_type'] === 'percentage') {
            $discount = round($eligibleSubtotal * ($val / 100), 2);
            if ($maxCap !== null && $maxCap > 0) {
                $discount = min($discount, $maxCap);
            }
            $discount = min($discount, $eligibleSubtotal);
        } elseif ($voucher['discount_type'] === 'fixed') {
            $discount = min($val, $eligibleSubtotal);
        } elseif ($voucher['discount_type'] === 'free_shipping') {
            $isFreeShipping = true;
            $cap            = ($maxCap !== null && $maxCap > 0) ? $maxCap : ($val > 0 ? $val : $shippingTotal);
            $discount       = min($shippingTotal, $cap);
        }

        return [
            'valid'            => true,
            'message'          => 'Voucher berhasil diterapkan!',
            'voucher'          => $voucher,
            'discount_amount'  => round($discount, 2),
            'is_free_shipping' => $isFreeShipping,
        ];
    }
}
