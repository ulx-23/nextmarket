<?php

namespace App\Libraries;

use RuntimeException;

class FinancialLedgerService
{
    public static function ensureSellerBalance(int $storeId): array
    {
        $db  = \Config\Database::connect();
        $row = $db->table('seller_balances')->where('store_id', $storeId)->get()->getRowArray();
        if (! $row) {
            $db->table('seller_balances')->insert([
                'store_id'              => $storeId,
                'held_balance'          => '0.00',
                'available_balance'     => '0.00',
                'pending_withdrawal'    => '0.00',
                'total_gross_earned'    => '0.00',
                'total_commission_paid' => '0.00',
                'total_net_earned'      => '0.00',
                'total_withdrawn'       => '0.00',
                'bank_verified'         => 0,
                'updated_at'            => date('Y-m-d H:i:s'),
            ]);
            $row = $db->table('seller_balances')->where('store_id', $storeId)->get()->getRowArray();
        }
        return $row;
    }

    /**
     * Called when order payment settles. Holds funds in escrow (held_balance), NOT available_balance.
     * Fully idempotent via unique idempotency_key.
     */
    public static function holdEscrowOnPayment(int $orderId): void
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $order = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            return;
        }

        $subOrders = $db->table('sub_orders')->where('order_id', $orderId)->get()->getResultArray();
        $db->transException(true)->transStart();

        // Record buyer service fee revenue if applicable
        if ((float) $order['service_fee'] > 0) {
            $feeKey = 'service_fee_order_' . $orderId;
            if (! $db->table('ledger_transactions')->where('idempotency_key', $feeKey)->countAllResults()) {
                $db->table('ledger_transactions')->insert([
                    'idempotency_key' => $feeKey,
                    'order_id'        => $orderId,
                    'entry_type'      => 'service_fee_revenue',
                    'direction'       => 'credit',
                    'bucket'          => 'marketplace_revenue',
                    'amount'          => $order['service_fee'],
                    'balance_after'   => $order['service_fee'],
                    'description'     => 'Biaya layanan pembeli untuk Order #' . $order['order_number'],
                    'created_at'      => $now,
                ]);
            }
        }

        foreach ($subOrders as $sub) {
            $subId   = (int) $sub['id'];
            $storeId = (int) $sub['store_id'];
            $idemKey = 'escrow_hold_sub_' . $subId;

            if ($db->table('ledger_transactions')->where('idempotency_key', $idemKey)->countAllResults() > 0) {
                continue;
            }

            self::ensureSellerBalance($storeId);
            $bal = $db->query('SELECT * FROM seller_balances WHERE store_id = ? FOR UPDATE', [$storeId])->getRowArray();

            $holdAmount = (float) $sub['seller_net_amount'];
            $newHeld    = round((float) $bal['held_balance'] + $holdAmount, 2);

            $db->table('seller_balances')->where('store_id', $storeId)->update([
                'held_balance' => $newHeld,
                'updated_at'   => $now,
            ]);

            $db->table('sub_orders')->where('id', $subId)->update([
                'fulfillment_status' => 'pending_confirmation',
                'escrow_status'      => 'held',
                'updated_at'         => $now,
            ]);

            if (! $db->table('marketplace_commissions')->where('sub_order_id', $subId)->countAllResults()) {
                $db->table('marketplace_commissions')->insert([
                    'sub_order_id'      => $subId,
                    'store_id'          => $storeId,
                    'gross_amount'      => $sub['total_amount'],
                    'commission_rate'   => $sub['commission_rate'],
                    'commission_amount' => $sub['commission_amount'],
                    'buyer_service_fee' => '0.00',
                    'net_seller_amount' => $sub['seller_net_amount'],
                    'status'            => 'held',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }

            $db->table('ledger_transactions')->insert([
                'idempotency_key' => $idemKey,
                'store_id'        => $storeId,
                'order_id'        => $orderId,
                'sub_order_id'    => $subId,
                'entry_type'      => 'escrow_hold',
                'direction'       => 'credit',
                'bucket'          => 'held',
                'amount'          => $holdAmount,
                'balance_after'   => $newHeld,
                'description'     => 'Dana tertahan (Escrow) Sub-Order #' . $sub['sub_order_number'],
                'created_at'      => $now,
            ]);
        }

        $db->transComplete();
    }

    /**
     * Releases escrow funds from held_balance to available_balance ONLY when order completes.
     */
    public static function releaseEscrowOnCompletion(int $subOrderId): bool
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $idemKey = 'escrow_release_sub_' . $subOrderId;
        if ($db->table('ledger_transactions')->where('idempotency_key', $idemKey)->countAllResults() > 0) {
            return true;
        }

        $db->transException(true)->transStart();

        $sub = $db->query('SELECT * FROM sub_orders WHERE id = ? FOR UPDATE', [$subOrderId])->getRowArray();
        if (! $sub || $sub['escrow_status'] !== 'held') {
            $db->transComplete();
            return false;
        }

        $storeId = (int) $sub['store_id'];
        self::ensureSellerBalance($storeId);
        $bal = $db->query('SELECT * FROM seller_balances WHERE store_id = ? FOR UPDATE', [$storeId])->getRowArray();

        $netAmount  = (float) $sub['seller_net_amount'];
        $commAmount = (float) $sub['commission_amount'];
        $grossAmt   = (float) $sub['total_amount'];

        $newHeld  = max(0, round((float) $bal['held_balance'] - $netAmount, 2));
        $newAvail = round((float) $bal['available_balance'] + $netAmount, 2);

        $db->table('seller_balances')->where('store_id', $storeId)->update([
            'held_balance'          => $newHeld,
            'available_balance'     => $newAvail,
            'total_gross_earned'    => round((float) $bal['total_gross_earned'] + $grossAmt, 2),
            'total_commission_paid' => round((float) $bal['total_commission_paid'] + $commAmount, 2),
            'total_net_earned'      => round((float) $bal['total_net_earned'] + $netAmount, 2),
            'updated_at'            => $now,
        ]);

        $db->table('sub_orders')->where('id', $subOrderId)->update([
            'fulfillment_status' => 'completed',
            'escrow_status'      => 'released',
            'completed_at'       => $now,
            'updated_at'         => $now,
        ]);

        $db->table('marketplace_commissions')->where('sub_order_id', $subOrderId)->update([
            'status'     => 'settled',
            'settled_at' => $now,
            'updated_at' => $now,
        ]);

        // Debit held bucket
        $db->table('ledger_transactions')->insert([
            'idempotency_key' => 'escrow_debit_held_sub_' . $subOrderId,
            'store_id'        => $storeId,
            'order_id'        => (int) $sub['order_id'],
            'sub_order_id'    => $subOrderId,
            'entry_type'      => 'escrow_release',
            'direction'       => 'debit',
            'bucket'          => 'held',
            'amount'          => $netAmount,
            'balance_after'   => $newHeld,
            'description'     => 'Pelepasan dana tertahan Sub-Order #' . $sub['sub_order_number'],
            'created_at'      => $now,
        ]);

        // Credit available bucket
        $db->table('ledger_transactions')->insert([
            'idempotency_key' => $idemKey,
            'store_id'        => $storeId,
            'order_id'        => (int) $sub['order_id'],
            'sub_order_id'    => $subOrderId,
            'entry_type'      => 'escrow_release',
            'direction'       => 'credit',
            'bucket'          => 'available',
            'amount'          => $netAmount,
            'balance_after'   => $newAvail,
            'description'     => 'Pendapatan bersih masuk Saldo Tersedia Sub-Order #' . $sub['sub_order_number'],
            'created_at'      => $now,
        ]);

        // Credit marketplace commission revenue
        if ($commAmount > 0) {
            $db->table('ledger_transactions')->insert([
                'idempotency_key' => 'commission_rev_sub_' . $subOrderId,
                'store_id'        => $storeId,
                'order_id'        => (int) $sub['order_id'],
                'sub_order_id'    => $subOrderId,
                'entry_type'      => 'commission_revenue',
                'direction'       => 'credit',
                'bucket'          => 'marketplace_revenue',
                'amount'          => $commAmount,
                'balance_after'   => $commAmount,
                'description'     => 'Komisi marketplace (' . $sub['commission_rate'] . '%) dari Sub-Order #' . $sub['sub_order_number'],
                'created_at'      => $now,
            ]);
        }

        // Increment store sales stats
        $db->query('UPDATE seller_stores SET total_sales = total_sales + 1 WHERE id = ?', [$storeId]);

        // Check if all sub-orders of parent order are completed
        $remaining = $db->table('sub_orders')
            ->where('order_id', (int) $sub['order_id'])
            ->whereNotIn('fulfillment_status', ['completed', 'cancelled', 'refunded'])
            ->countAllResults();

        if ($remaining === 0) {
            $db->table('orders')->where('id', (int) $sub['order_id'])->update([
                'order_status' => 'completed',
                'completed_at' => $now,
                'updated_at'   => $now,
            ]);
        }

        $db->transComplete();
        return true;
    }

    /**
     * Reverses escrow when a refund is approved.
     */
    public static function refundEscrow(int $subOrderId, int $refundId): bool
    {
        $db      = \Config\Database::connect();
        $now     = date('Y-m-d H:i:s');
        $idemKey = 'refund_reversal_sub_' . $subOrderId . '_ref_' . $refundId;

        if ($db->table('ledger_transactions')->where('idempotency_key', $idemKey)->countAllResults() > 0) {
            return true;
        }

        $db->transException(true)->transStart();

        $sub = $db->query('SELECT * FROM sub_orders WHERE id = ? FOR UPDATE', [$subOrderId])->getRowArray();
        if (! $sub) {
            $db->transComplete();
            return false;
        }

        $storeId   = (int) $sub['store_id'];
        $netAmount = (float) $sub['seller_net_amount'];
        self::ensureSellerBalance($storeId);
        $bal = $db->query('SELECT * FROM seller_balances WHERE store_id = ? FOR UPDATE', [$storeId])->getRowArray();

        $bucket       = 'held';
        $balanceAfter = (float) $bal['held_balance'];

        if ($sub['escrow_status'] === 'held') {
            $balanceAfter = max(0, round((float) $bal['held_balance'] - $netAmount, 2));
            $db->table('seller_balances')->where('store_id', $storeId)->update([
                'held_balance' => $balanceAfter,
                'updated_at'   => $now,
            ]);
        } elseif ($sub['escrow_status'] === 'released') {
            $bucket       = 'available';
            $balanceAfter = max(0, round((float) $bal['available_balance'] - $netAmount, 2));
            $db->table('seller_balances')->where('store_id', $storeId)->update([
                'available_balance' => $balanceAfter,
                'updated_at'        => $now,
            ]);
        }

        $db->table('sub_orders')->where('id', $subOrderId)->update([
            'fulfillment_status' => 'refunded',
            'escrow_status'      => 'refunded',
            'updated_at'         => $now,
        ]);

        $db->table('marketplace_commissions')->where('sub_order_id', $subOrderId)->update([
            'status'     => 'refunded',
            'updated_at' => $now,
        ]);

        $db->table('ledger_transactions')->insert([
            'idempotency_key' => $idemKey,
            'store_id'        => $storeId,
            'order_id'        => (int) $sub['order_id'],
            'sub_order_id'    => $subOrderId,
            'entry_type'      => 'order_refund',
            'direction'       => 'debit',
            'bucket'          => $bucket,
            'amount'          => $netAmount,
            'balance_after'   => $balanceAfter,
            'description'     => 'Pengembalian dana (Refund) Sub-Order #' . $sub['sub_order_number'],
            'created_at'      => $now,
        ]);

        $db->transComplete();
        return true;
    }

    /**
     * Seller submits withdrawal request from available_balance.
     */
    public static function requestWithdrawal(int $storeId, int $userId, float $amount): array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $minWithdraw = (float) marketplace_setting('min_withdrawal_amount', 50000);
        if ($amount < $minWithdraw) {
            throw new RuntimeException('Nominal penarikan minimum adalah ' . rupiah($minWithdraw) . '.');
        }

        $db->transException(true)->transStart();

        self::ensureSellerBalance($storeId);
        $bal = $db->query('SELECT * FROM seller_balances WHERE store_id = ? FOR UPDATE', [$storeId])->getRowArray();

        if (empty($bal['bank_name']) || empty($bal['bank_account_number']) || empty($bal['bank_account_holder'])) {
            throw new RuntimeException('Silakan lengkapi informasi rekening bank toko Anda terlebih dahulu.');
        }

        if ((float) $bal['available_balance'] < $amount) {
            throw new RuntimeException('Saldo tersedia tidak mencukupi untuk penarikan ini.');
        }

        $adminFee  = (float) marketplace_setting('withdrawal_admin_fee', 0);
        $netPayout = max(0, round($amount - $adminFee, 2));
        $wdNumber  = 'WD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $newAvail   = round((float) $bal['available_balance'] - $amount, 2);
        $newPending = round((float) $bal['pending_withdrawal'] + $amount, 2);

        $db->table('seller_balances')->where('store_id', $storeId)->update([
            'available_balance'  => $newAvail,
            'pending_withdrawal' => $newPending,
            'updated_at'         => $now,
        ]);

        $db->table('seller_withdrawals')->insert([
            'withdrawal_number'   => $wdNumber,
            'store_id'            => $storeId,
            'requested_by'        => $userId,
            'amount'              => $amount,
            'admin_fee'           => $adminFee,
            'net_payout'          => $netPayout,
            'bank_name'           => $bal['bank_name'],
            'bank_account_number' => $bal['bank_account_number'],
            'bank_account_holder' => $bal['bank_account_holder'],
            'status'              => 'pending',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $wdId = (int) $db->insertID();

        $db->table('ledger_transactions')->insert([
            'idempotency_key' => 'wd_req_' . $wdNumber,
            'store_id'        => $storeId,
            'withdrawal_id'   => $wdId,
            'entry_type'      => 'withdrawal_request',
            'direction'       => 'debit',
            'bucket'          => 'available',
            'amount'          => $amount,
            'balance_after'   => $newAvail,
            'description'     => 'Pengajuan pencairan dana #' . $wdNumber,
            'created_at'      => $now,
        ]);

        $db->transComplete();

        return [
            'id'                => $wdId,
            'withdrawal_number' => $wdNumber,
            'amount'            => $amount,
        ];
    }

    /**
     * Admin approves (marks paid) or rejects a seller withdrawal request.
     */
    public static function processWithdrawal(
        int $withdrawalId,
        int $adminId,
        string $action,
        ?string $referenceCode = null,
        ?string $adminNote = null
    ): void {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->transException(true)->transStart();

        $wd = $db->query('SELECT * FROM seller_withdrawals WHERE id = ? FOR UPDATE', [$withdrawalId])->getRowArray();
        if (! $wd || ! in_array($wd['status'], ['pending', 'approved'], true)) {
            throw new RuntimeException('Pengajuan pencairan tidak ditemukan atau sudah diproses.');
        }

        $storeId = (int) $wd['store_id'];
        $amount  = (float) $wd['amount'];
        $bal     = $db->query('SELECT * FROM seller_balances WHERE store_id = ? FOR UPDATE', [$storeId])->getRowArray();

        $newPending = max(0, round((float) $bal['pending_withdrawal'] - $amount, 2));

        if ($action === 'paid') {
            $newWithdrawn = round((float) $bal['total_withdrawn'] + $amount, 2);

            $db->table('seller_balances')->where('store_id', $storeId)->update([
                'pending_withdrawal' => $newPending,
                'total_withdrawn'    => $newWithdrawn,
                'bank_verified'      => 1,
                'updated_at'         => $now,
            ]);

            $db->table('seller_withdrawals')->where('id', $withdrawalId)->update([
                'status'         => 'paid',
                'reference_code' => $referenceCode ?: ('TRX-' . strtoupper(bin2hex(random_bytes(4)))),
                'admin_note'     => $adminNote,
                'processed_by'   => $adminId,
                'processed_at'   => $now,
                'updated_at'     => $now,
            ]);

            $db->table('ledger_transactions')->insert([
                'idempotency_key' => 'wd_paid_' . $wd['withdrawal_number'],
                'store_id'        => $storeId,
                'withdrawal_id'   => $withdrawalId,
                'entry_type'      => 'withdrawal_paid',
                'direction'       => 'debit',
                'bucket'          => 'withdrawal',
                'amount'          => $amount,
                'balance_after'   => (float) $bal['available_balance'],
                'description'     => 'Pencairan dana berhasil ditransfer #' . $wd['withdrawal_number'],
                'created_at'      => $now,
            ]);

            NotificationService::notify(
                (int) $wd['requested_by'],
                'withdrawal_paid',
                'Pencairan Dana Berhasil',
                'Dana sebesar ' . rupiah($wd['net_payout']) . ' untuk #' . $wd['withdrawal_number'] . ' telah ditransfer ke rekening Anda.',
                '/seller/finance'
            );
        } elseif ($action === 'rejected') {
            $newAvail = round((float) $bal['available_balance'] + $amount, 2);

            $db->table('seller_balances')->where('store_id', $storeId)->update([
                'available_balance'  => $newAvail,
                'pending_withdrawal' => $newPending,
                'updated_at'         => $now,
            ]);

            $db->table('seller_withdrawals')->where('id', $withdrawalId)->update([
                'status'       => 'rejected',
                'admin_note'   => $adminNote,
                'processed_by' => $adminId,
                'processed_at' => $now,
                'updated_at'   => $now,
            ]);

            $db->table('ledger_transactions')->insert([
                'idempotency_key' => 'wd_rej_' . $wd['withdrawal_number'],
                'store_id'        => $storeId,
                'withdrawal_id'   => $withdrawalId,
                'entry_type'      => 'withdrawal_refund',
                'direction'       => 'credit',
                'bucket'          => 'available',
                'amount'          => $amount,
                'balance_after'   => $newAvail,
                'description'     => 'Pengembalian saldo karena pencairan ditolak #' . $wd['withdrawal_number'],
                'created_at'      => $now,
            ]);

            NotificationService::notify(
                (int) $wd['requested_by'],
                'withdrawal_rejected',
                'Pencairan Dana Ditolak',
                'Pengajuan #' . $wd['withdrawal_number'] . ' ditolak dan saldo telah dikembalikan. Catatan: ' . ($adminNote ?: '-'),
                '/seller/finance'
            );
        }

        $db->transComplete();
    }
}
