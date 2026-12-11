<?php

namespace App\Libraries;

use RuntimeException;

class MidtransService
{
    public static function isLiveMidtransConfigured(): bool
    {
        $serverKey = trim((string) env('midtrans.serverKey', ''));
        $clientKey = trim((string) env('midtrans.clientKey', ''));
        return $serverKey !== '' && $clientKey !== '';
    }

    public static function getClientKey(): string
    {
        return trim((string) env('midtrans.clientKey', ''));
    }

    /**
     * Creates Snap payment token via Midtrans Sandbox SDK or clearly labeled Dev Simulator.
     */
    public static function createTransaction(array $order, array $buyer, array $items): array
    {
        $db      = \Config\Database::connect();
        $now     = date('Y-m-d H:i:s');
        $trxCode = $order['order_number'];

        if (self::isLiveMidtransConfigured() && ENVIRONMENT !== 'testing') {
            \Midtrans\Config::$serverKey    = trim((string) env('midtrans.serverKey', ''));
            \Midtrans\Config::$isProduction = (bool) env('midtrans.isProduction', false);
            \Midtrans\Config::$isSanitized  = true;
            \Midtrans\Config::$is3ds        = true;

            $params = [
                'transaction_details' => [
                    'order_id'     => $trxCode,
                    'gross_amount' => (int) round((float) $order['grand_total']),
                ],
                'customer_details' => [
                    'first_name' => $buyer['name'],
                    'email'      => $buyer['email'],
                    'phone'      => $order['recipient_phone'],
                ],
            ];

            $snapToken = \Midtrans\Snap::getSnapToken($params);
            $gateway   = 'midtrans';
        } else {
            // Clearly labeled Development Sandbox Simulator Token
            $snapToken = 'SIM-SNAP-' . strtoupper(bin2hex(random_bytes(8)));
            $gateway   = 'simulator';
        }

        $expiredAt = date('Y-m-d H:i:s', time() + 86400);

        $db->table('payments')->insert([
            'order_id'         => (int) $order['id'],
            'transaction_code' => $trxCode,
            'gateway'          => $gateway,
            'payment_method'   => $gateway === 'midtrans' ? 'midtrans_snap' : 'dev_simulator',
            'snap_token'       => $snapToken,
            'gross_amount'     => $order['grand_total'],
            'status'           => 'pending',
            'expired_at'       => $expiredAt,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $paymentId = (int) $db->insertID();

        $db->table('payment_logs')->insert([
            'payment_id'         => $paymentId,
            'order_number'       => $trxCode,
            'event_type'         => 'create_transaction',
            'status_code'        => '201',
            'transaction_status' => 'pending',
            'signature_valid'    => 1,
            'raw_payload'        => json_encode(['gateway' => $gateway, 'snap_token' => $snapToken]),
            'ip_address'         => '127.0.0.1',
            'created_at'         => $now,
        ]);

        return [
            'payment_id' => $paymentId,
            'gateway'    => $gateway,
            'snap_token' => $snapToken,
            'expired_at' => $expiredAt,
        ];
    }

    /**
     * Verifies Midtrans SHA-512 webhook signature: SHA512(order_id + status_code + gross_amount + ServerKey)
     */
    public static function verifyWebhookSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = trim((string) env('midtrans.serverKey', ''));
        if ($serverKey === '') {
            // In dev simulator mode with no serverKey set, fall back to app encryption key for signed test webhooks
            $serverKey = (string) env('encryption.key', 'nextmarket-dev-secret');
        }
        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        return hash_equals($expected, $signatureKey);
    }

    public static function generateSignatureForPayload(string $orderId, string $statusCode, string $grossAmount): string
    {
        $serverKey = trim((string) env('midtrans.serverKey', ''));
        if ($serverKey === '') {
            $serverKey = (string) env('encryption.key', 'nextmarket-dev-secret');
        }
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    /**
     * Processes verified payment status transition (settlement, capture, pending, deny, expire, cancel, refund).
     * Never trusts unverified frontend flags.
     */
    public static function processPaymentNotification(array $payload, bool $signatureValid, string $ipAddress = '127.0.0.1'): array
    {
        $db          = \Config\Database::connect();
        $now         = date('Y-m-d H:i:s');
        $orderNumber = (string) ($payload['order_id'] ?? '');
        $trxStatus   = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
        $statusCode  = (string) ($payload['status_code'] ?? '200');
        $payChannel  = (string) ($payload['payment_type'] ?? 'bank_transfer');
        $midtransId  = (string) ($payload['transaction_id'] ?? ('MID-' . strtoupper(bin2hex(random_bytes(4)))));

        $payment = $db->table('payments')->where('transaction_code', $orderNumber)->get()->getRowArray();

        $db->table('payment_logs')->insert([
            'payment_id'         => $payment ? (int) $payment['id'] : null,
            'order_number'       => $orderNumber,
            'event_type'         => 'webhook_notification',
            'status_code'        => $statusCode,
            'transaction_status' => $trxStatus,
            'signature_valid'    => $signatureValid ? 1 : 0,
            'raw_payload'        => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'ip_address'         => $ipAddress,
            'created_at'         => $now,
        ]);

        if (! $signatureValid) {
            throw new RuntimeException('Invalid webhook signature.');
        }

        if (! $payment) {
            throw new RuntimeException('Transaksi pembayaran tidak ditemukan.');
        }

        $order = $db->table('orders')->where('id', (int) $payment['order_id'])->get()->getRowArray();
        if (! $order) {
            throw new RuntimeException('Order tidak ditemukan.');
        }

        $orderId = (int) $order['id'];

        if ($trxStatus === 'settlement' || ($trxStatus === 'capture' && $fraudStatus === 'accept')) {
            if ($order['payment_status'] !== 'paid') {
                $db->transException(true)->transStart();

                $db->table('payments')->where('id', (int) $payment['id'])->update([
                    'status'                  => $trxStatus,
                    'payment_channel'         => $payChannel,
                    'midtrans_transaction_id' => $midtransId,
                    'paid_at'                 => $now,
                    'updated_at'              => $now,
                ]);

                $db->table('orders')->where('id', $orderId)->update([
                    'payment_status' => 'paid',
                    'order_status'   => 'processing',
                    'paid_at'        => $now,
                    'updated_at'     => $now,
                ]);

                $db->transComplete();

                // Hold seller funds in Escrow (NOT immediately released!)
                FinancialLedgerService::holdEscrowOnPayment($orderId);

                // Notify buyer
                NotificationService::notify(
                    (int) $order['user_id'],
                    'payment_success',
                    'Pembayaran Berhasil #' . $order['order_number'],
                    'Pembayaran sebesar ' . rupiah($order['grand_total']) . ' telah diverifikasi. Pesanan diteruskan ke penjual.',
                    '/buyer/orders/' . $order['order_number']
                );

                // Notify each seller store owner
                $subs = $db->table('sub_orders so')
                    ->select('so.sub_order_number, ss.user_id AS seller_user_id')
                    ->join('seller_stores ss', 'ss.id = so.store_id')
                    ->where('so.order_id', $orderId)
                    ->get()->getResultArray();

                foreach ($subs as $sub) {
                    NotificationService::notify(
                        (int) $sub['seller_user_id'],
                        'new_order',
                        'Pesanan Baru #' . $sub['sub_order_number'],
                        'Anda menerima pesanan baru yang sudah dibayar. Segera konfirmasi dan kemas pesanan!',
                        '/seller/orders/' . $sub['sub_order_number']
                    );
                }
            }
        } elseif ($trxStatus === 'pending') {
            $db->table('payments')->where('id', (int) $payment['id'])->update([
                'status'          => 'pending',
                'payment_channel' => $payChannel,
                'updated_at'      => $now,
            ]);
        } elseif (in_array($trxStatus, ['deny', 'expire', 'cancel'], true)) {
            if (! in_array($order['order_status'], ['cancelled', 'completed'], true) && $order['payment_status'] !== 'paid') {
                self::cancelOrderAndRestoreStock($orderId, $trxStatus);

                $db->table('payments')->where('id', (int) $payment['id'])->update([
                    'status'     => $trxStatus,
                    'updated_at' => $now,
                ]);

                NotificationService::notify(
                    (int) $order['user_id'],
                    'payment_failed',
                    'Pembayaran ' . strtoupper($trxStatus) . ' #' . $order['order_number'],
                    'Pembayaran untuk pesanan #' . $order['order_number'] . ' berstatus ' . $trxStatus . ' dan stok telah dikembalikan.',
                    '/buyer/orders/' . $order['order_number']
                );
            }
        } elseif ($trxStatus === 'refund') {
            $db->table('payments')->where('id', (int) $payment['id'])->update([
                'status'      => 'refund',
                'refunded_at' => $now,
                'updated_at'  => $now,
            ]);
            $db->table('orders')->where('id', $orderId)->update([
                'payment_status' => 'refunded',
                'order_status'   => 'refunded',
                'updated_at'     => $now,
            ]);
        }

        return ['ok' => true, 'order_number' => $orderNumber, 'status' => $trxStatus];
    }

    public static function cancelOrderAndRestoreStock(int $orderId, string $paymentStatus = 'cancelled'): void
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->transException(true)->transStart();

        $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->getRowArray();
        if (! $order || $order['order_status'] === 'cancelled') {
            $db->transComplete();
            return;
        }

        $items = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
        foreach ($items as $item) {
            $qty       = (int) $item['quantity'];
            $productId = (int) $item['product_id'];
            $variantId = $item['variant_id'] ? (int) $item['variant_id'] : null;

            if ($variantId) {
                $db->query('UPDATE product_stocks SET stock = stock + ?, updated_at = ? WHERE product_id = ? AND variant_id = ?', [$qty, $now, $productId, $variantId]);
            } else {
                $db->query('UPDATE product_stocks SET stock = stock + ?, updated_at = ? WHERE product_id = ? AND variant_id IS NULL', [$qty, $now, $productId]);
            }
            $db->query('UPDATE products SET sold_count = GREATEST(0, sold_count - ?) WHERE id = ?', [$qty, $productId]);
        }

        $mappedPayStatus = match ($paymentStatus) {
            'expire' => 'expired',
            'deny'   => 'failed',
            default  => 'cancelled',
        };

        $db->table('orders')->where('id', $orderId)->update([
            'payment_status' => $mappedPayStatus,
            'order_status'   => 'cancelled',
            'cancelled_at'   => $now,
            'updated_at'     => $now,
        ]);

        $db->table('sub_orders')->where('order_id', $orderId)->update([
            'fulfillment_status' => 'cancelled',
            'updated_at'         => $now,
        ]);

        $db->transComplete();
    }
}
