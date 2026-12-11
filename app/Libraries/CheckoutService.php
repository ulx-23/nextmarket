<?php

namespace App\Libraries;

use RuntimeException;

class CheckoutService
{
    /**
     * Resolves current Flash Sale price if product has an active flash sale with remaining quota.
     */
    public static function getActiveFlashSalePrice(int $productId): ?array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $row = $db->table('flash_sale_products fsp')
            ->select('fsp.*, fs.title AS flash_title, fs.end_time')
            ->join('flash_sales fs', 'fs.id = fsp.flash_sale_id')
            ->where('fsp.product_id', $productId)
            ->where('fsp.is_active', 1)
            ->where('fs.is_active', 1)
            ->where('fs.start_time <=', $now)
            ->where('fs.end_time >=', $now)
            ->where('fsp.sold < fsp.quota')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Atomically processes a multi-seller checkout:
     * 1. Re-validates backend prices, active status, & locks product_stocks rows (FOR UPDATE)
     * 2. Splits cart items into per-seller sub_orders
     * 3. Validates & applies store vouchers & marketplace vouchers
     * 4. Calculates per-seller shipping & marketplace commission
     * 5. Deducts stock, records order_items, shipments, voucher_usages, and Midtrans payment
     *
     * @param array<int, string> $shippingSelections [store_id => 'jne:REG']
     * @param array<int, string> $storeVoucherCodes  [store_id => 'TOKO10']
     * @param array<int, string> $buyerNotes         [store_id => 'Packing bubble wrap']
     */
    public static function processCheckout(
        int $userId,
        int $addressId,
        array $shippingSelections = [],
        array $storeVoucherCodes = [],
        ?string $marketplaceVoucherCode = null,
        array $buyerNotes = [],
        ?string $orderNotes = null
    ): array {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $address = $db->table('user_addresses')
            ->where('id', $addressId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if (! $address) {
            throw new RuntimeException('Alamat pengiriman tidak valid.');
        }

        $buyer = $db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $buyer) {
            throw new RuntimeException('Data pembeli tidak ditemukan.');
        }

        $cart = $db->table('carts')->where('user_id', $userId)->get()->getRowArray();
        if (! $cart) {
            throw new RuntimeException('Keranjang belanja Anda kosong.');
        }

        $rawItems = $db->table('cart_items')
            ->where('cart_id', (int) $cart['id'])
            ->where('is_selected', 1)
            ->get()
            ->getResultArray();

        if (empty($rawItems)) {
            throw new RuntimeException('Pilih minimal satu produk di keranjang untuk checkout.');
        }

        $commissionRate = (float) marketplace_setting('default_commission_rate', 5.0);
        $serviceFee     = (float) marketplace_setting('buyer_service_fee', 2000.0);

        $db->transException(true)->transStart();

        // Group & validate items under row-level locks
        $storeGroups      = [];
        $subtotalProducts = 0.0;

        foreach ($rawItems as $ci) {
            $productId = (int) $ci['product_id'];
            $variantId = $ci['variant_id'] ? (int) $ci['variant_id'] : null;
            $qty       = max(1, (int) $ci['quantity']);

            $product = $db->table('products p')
                ->select('p.*, ss.store_name, ss.city AS store_city, ss.city_code AS store_city_code, ss.user_id AS seller_user_id, ss.is_open, ss.verification_status')
                ->join('seller_stores ss', 'ss.id = p.store_id')
                ->where('p.id', $productId)
                ->where('p.deleted_at IS NULL')
                ->get()
                ->getRowArray();

            if (! $product || $product['status'] !== 'active' || $product['moderation_status'] !== 'approved') {
                throw new RuntimeException('Produk "' . ($product['name'] ?? '#' . $productId) . '" sudah tidak aktif.');
            }
            if ((int) $product['seller_user_id'] === $userId) {
                throw new RuntimeException('Anda tidak dapat membeli produk dari toko Anda sendiri.');
            }
            if ((int) $product['is_open'] !== 1 || $product['verification_status'] !== 'approved') {
                throw new RuntimeException('Toko "' . $product['store_name'] . '" sedang tutup atau belum terverifikasi.');
            }

            $unitPrice    = effective_price($product);
            $sku          = $product['sku'];
            $weightGram   = (int) $product['weight_gram'];
            $variantLabel = null;

            $flash = self::getActiveFlashSalePrice($productId);
            if ($flash) {
                $unitPrice = (float) $flash['flash_price'];
            }

            if ($variantId !== null) {
                $variant = $db->table('product_variants')
                    ->where('id', $variantId)
                    ->where('product_id', $productId)
                    ->where('is_active', 1)
                    ->get()
                    ->getRowArray();

                if (! $variant) {
                    throw new RuntimeException('Variasi untuk produk "' . $product['name'] . '" tidak tersedia.');
                }

                if (! $flash) {
                    $unitPrice = (! empty($variant['discount_price']) && (float) $variant['discount_price'] > 0 && (float) $variant['discount_price'] < (float) $variant['price'])
                        ? (float) $variant['discount_price']
                        : (float) $variant['price'];
                }
                $sku          = $variant['sku'];
                $weightGram   = (int) ($variant['weight_gram'] ?: $weightGram);
                $variantLabel = trim(($variant['color'] ? 'Warna: ' . $variant['color'] : '') . ($variant['size'] ? ' | Ukuran: ' . $variant['size'] : ''), ' |');
                if ($variantLabel === '') {
                    $variantLabel = $variant['variant_name'];
                }

                $stockRow = $db->query(
                    'SELECT * FROM product_stocks WHERE product_id = ? AND variant_id = ? FOR UPDATE',
                    [$productId, $variantId]
                )->getRowArray();
            } else {
                $stockRow = $db->query(
                    'SELECT * FROM product_stocks WHERE product_id = ? AND variant_id IS NULL FOR UPDATE',
                    [$productId]
                )->getRowArray();
            }

            $availableStock = (int) ($stockRow['stock'] ?? 0);
            if (! $stockRow || $availableStock < $qty) {
                throw new RuntimeException('Stok produk "' . $product['name'] . '" tidak mencukupi (tersisa ' . $availableStock . ').');
            }

            // Deduct stock atomically
            $db->table('product_stocks')->where('id', (int) $stockRow['id'])->update([
                'stock'      => $availableStock - $qty,
                'updated_at' => $now,
            ]);

            $db->query('UPDATE products SET sold_count = sold_count + ? WHERE id = ?', [$qty, $productId]);

            if ($flash) {
                $db->query('UPDATE flash_sale_products SET sold = sold + ? WHERE id = ?', [$qty, (int) $flash['id']]);
            }

            $primaryImg = $db->table('product_images')
                ->where('product_id', $productId)
                ->orderBy('is_primary', 'DESC')
                ->orderBy('sort_order', 'ASC')
                ->get()
                ->getRowArray();

            $lineSubtotal     = round($unitPrice * $qty, 2);
            $subtotalProducts = round($subtotalProducts + $lineSubtotal, 2);
            $storeId          = (int) $product['store_id'];

            if (! isset($storeGroups[$storeId])) {
                $storeGroups[$storeId] = [
                    'store_id'        => $storeId,
                    'store_name'      => $product['store_name'],
                    'store_city'      => $product['store_city'],
                    'store_city_code' => $product['store_city_code'] ?: 'CGK',
                    'subtotal'        => 0.0,
                    'total_weight'    => 0,
                    'items'           => [],
                ];
            }

            $storeGroups[$storeId]['subtotal']     = round($storeGroups[$storeId]['subtotal'] + $lineSubtotal, 2);
            $storeGroups[$storeId]['total_weight'] += ($weightGram * $qty);
            $storeGroups[$storeId]['items'][]       = [
                'cart_item_id'  => (int) $ci['id'],
                'product_id'    => $productId,
                'variant_id'    => $variantId,
                'product_name'  => $product['name'],
                'product_slug'  => $product['slug'],
                'product_image' => $primaryImg['image_path'] ?? null,
                'sku'           => $sku,
                'variant_label' => $variantLabel,
                'unit_price'    => $unitPrice,
                'quantity'      => $qty,
                'weight_gram'   => $weightGram,
                'subtotal'      => $lineSubtotal,
            ];
        }

        // Calculate per-store shipping & store vouchers
        $totalShipping      = 0.0;
        $storeDiscountTotal = 0.0;

        foreach ($storeGroups as $storeId => &$group) {
            $selectedKey          = $shippingSelections[$storeId] ?? 'jne:REG';
            $shipOpt              = ShippingService::resolveSelectedOption($group['store_city_code'], $address['city_code'] ?: 'CGK', $group['total_weight'], $selectedKey);
            $group['shipping']    = $shipOpt;
            $totalShipping        = round($totalShipping + (float) $shipOpt['cost'], 2);
            $group['voucher']     = null;
            $group['store_disc']  = 0.0;

            $storeCode = trim((string) ($storeVoucherCodes[$storeId] ?? ''));
            if ($storeCode !== '') {
                $vRes = VoucherService::validateAndCalculate($storeCode, $userId, $group['subtotal'], (float) $shipOpt['cost'], $storeId);
                if (! $vRes['valid']) {
                    throw new RuntimeException('Voucher Toko (' . $storeCode . '): ' . $vRes['message']);
                }
                if ($vRes['voucher']['scope'] !== 'store' || (int) $vRes['voucher']['store_id'] !== $storeId) {
                    throw new RuntimeException('Kode voucher ' . $storeCode . ' bukan voucher milik toko ' . $group['store_name'] . '.');
                }
                $group['voucher']    = $vRes['voucher'];
                $group['store_disc'] = (float) $vRes['discount_amount'];
                $storeDiscountTotal  = round($storeDiscountTotal + $group['store_disc'], 2);
            }
        }
        unset($group);

        // Validate marketplace voucher if provided
        $marketplaceVoucher  = null;
        $marketplaceDiscount = 0.0;
        $shippingDiscount    = 0.0;
        $netProductAfterStore = max(0, round($subtotalProducts - $storeDiscountTotal, 2));

        $mpCode = trim((string) ($marketplaceVoucherCode ?? ''));
        if ($mpCode !== '') {
            $mpRes = VoucherService::validateAndCalculate($mpCode, $userId, $netProductAfterStore, $totalShipping, null);
            if (! $mpRes['valid']) {
                throw new RuntimeException('Voucher Marketplace (' . $mpCode . '): ' . $mpRes['message']);
            }
            if ($mpRes['voucher']['scope'] !== 'marketplace') {
                throw new RuntimeException('Kode voucher ' . $mpCode . ' bukan voucher marketplace.');
            }
            $marketplaceVoucher = $mpRes['voucher'];
            if ($mpRes['is_free_shipping']) {
                $shippingDiscount = (float) $mpRes['discount_amount'];
            } else {
                $marketplaceDiscount = (float) $mpRes['discount_amount'];
            }
        }

        $grandTotal = max(
            1000,
            round($subtotalProducts - $storeDiscountTotal - $marketplaceDiscount + $totalShipping - $shippingDiscount + $serviceFee, 2)
        );

        $orderNumber = 'NM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        // Insert master order
        $db->table('orders')->insert([
            'order_number'           => $orderNumber,
            'user_id'                => $userId,
            'recipient_name'         => $address['recipient_name'],
            'recipient_phone'        => $address['phone'],
            'shipping_province'      => $address['province'],
            'shipping_city'          => $address['city'],
            'shipping_city_code'     => $address['city_code'] ?: 'CGK',
            'shipping_district'      => $address['district'],
            'shipping_postal_code'   => $address['postal_code'],
            'shipping_address'       => $address['full_address'],
            'subtotal_products'      => $subtotalProducts,
            'total_shipping'         => $totalShipping,
            'marketplace_discount'   => $marketplaceDiscount,
            'store_discount_total'   => $storeDiscountTotal,
            'shipping_discount'      => $shippingDiscount,
            'service_fee'            => $serviceFee,
            'grand_total'            => $grandTotal,
            'marketplace_voucher_id' => $marketplaceVoucher ? (int) $marketplaceVoucher['id'] : null,
            'payment_status'         => 'unpaid',
            'order_status'           => 'awaiting_payment',
            'notes'                  => $orderNotes,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);
        $orderId = (int) $db->insertID();

        if ($marketplaceVoucher) {
            $db->table('voucher_usages')->insert([
                'voucher_id'      => (int) $marketplaceVoucher['id'],
                'user_id'         => $userId,
                'order_id'        => $orderId,
                'discount_amount' => $marketplaceDiscount + $shippingDiscount,
                'used_at'         => $now,
            ]);
            $db->query('UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?', [(int) $marketplaceVoucher['id']]);
        }

        // Create sub_orders, order_items, shipments per seller
        $subIdx       = 1;
        $allOrderItems = [];

        foreach ($storeGroups as $storeId => $group) {
            $subNumber = $orderNumber . '-S' . $subIdx++;
            $shipCost  = (float) $group['shipping']['cost'];
            $ratio     = $subtotalProducts > 0 ? ($group['subtotal'] / $subtotalProducts) : 0;
            $allocMp   = round($marketplaceDiscount * $ratio, 2);

            // Seller receives (subtotal - store_disc) + shipping_cost, minus commission on product revenue
            // Marketplace subsidizes marketplace_discount & shipping_discount so seller isn't penalized for platform promos!
            $sellerProductBase = max(0, round($group['subtotal'] - $group['store_disc'], 2));
            $subTotalAmount    = round($sellerProductBase + $shipCost, 2);
            $commAmount        = round($sellerProductBase * ($commissionRate / 100), 2);
            $sellerNet         = max(0, round($subTotalAmount - $commAmount, 2));

            $db->table('sub_orders')->insert([
                'order_id'                       => $orderId,
                'store_id'                       => $storeId,
                'sub_order_number'               => $subNumber,
                'subtotal'                       => $group['subtotal'],
                'shipping_cost'                  => $shipCost,
                'store_voucher_id'               => $group['voucher'] ? (int) $group['voucher']['id'] : null,
                'store_discount'                 => $group['store_disc'],
                'allocated_marketplace_discount' => $allocMp,
                'total_amount'                   => $subTotalAmount,
                'commission_rate'                => $commissionRate,
                'commission_amount'              => $commAmount,
                'seller_net_amount'              => $sellerNet,
                'fulfillment_status'             => 'awaiting_payment',
                'escrow_status'                  => 'none',
                'buyer_note'                     => $buyerNotes[$storeId] ?? null,
                'created_at'                     => $now,
                'updated_at'                     => $now,
            ]);
            $subOrderId = (int) $db->insertID();

            if ($group['voucher']) {
                $db->table('voucher_usages')->insert([
                    'voucher_id'      => (int) $group['voucher']['id'],
                    'user_id'         => $userId,
                    'order_id'        => $orderId,
                    'sub_order_id'    => $subOrderId,
                    'discount_amount' => $group['store_disc'],
                    'used_at'         => $now,
                ]);
                $db->query('UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?', [(int) $group['voucher']['id']]);
            }

            foreach ($group['items'] as $it) {
                $db->table('order_items')->insert([
                    'order_id'      => $orderId,
                    'sub_order_id'  => $subOrderId,
                    'product_id'    => $it['product_id'],
                    'variant_id'    => $it['variant_id'],
                    'product_name'  => $it['product_name'],
                    'product_slug'  => $it['product_slug'],
                    'product_image' => $it['product_image'],
                    'sku'           => $it['sku'],
                    'variant_label' => $it['variant_label'],
                    'unit_price'    => $it['unit_price'],
                    'quantity'      => $it['quantity'],
                    'weight_gram'   => $it['weight_gram'],
                    'subtotal'      => $it['subtotal'],
                    'is_reviewed'   => 0,
                    'created_at'    => $now,
                ]);
                $allOrderItems[] = $it;
            }

            $initTracking = ShippingService::appendTrackingEvent(
                null,
                'waiting',
                'Pesanan dibuat, menunggu konfirmasi pembayaran.',
                $group['store_city']
            );

            $db->table('shipments')->insert([
                'sub_order_id'     => $subOrderId,
                'courier_code'     => $group['shipping']['courier_code'],
                'courier_name'     => $group['shipping']['courier_name'],
                'service_code'     => $group['shipping']['service_code'],
                'service_name'     => $group['shipping']['service_name'],
                'etd_days'         => $group['shipping']['etd'],
                'weight_gram'      => $group['total_weight'],
                'shipping_cost'    => $shipCost,
                'is_simulated'     => (int) $group['shipping']['is_simulated'],
                'origin_city'      => $group['store_city'],
                'destination_city' => $address['city'],
                'status'           => 'waiting',
                'tracking_history' => $initTracking,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        // Remove checked-out items from cart
        $db->table('cart_items')
            ->where('cart_id', (int) $cart['id'])
            ->where('is_selected', 1)
            ->delete();

        $orderRow = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
        $payInfo  = MidtransService::createTransaction($orderRow, $buyer, $allOrderItems);

        $db->transComplete();

        AuditService::log(
            'checkout_created',
            'orders',
            $orderId,
            'Buyer membuat pesanan multi-seller #' . $orderNumber . ' senilai ' . rupiah($grandTotal),
            null,
            ['order_number' => $orderNumber, 'grand_total' => $grandTotal, 'stores_count' => count($storeGroups)],
            $userId,
            'buyer'
        );

        NotificationService::notify(
            $userId,
            'order_created',
            'Menunggu Pembayaran #' . $orderNumber,
            'Pesanan #' . $orderNumber . ' berhasil dibuat dengan total ' . rupiah($grandTotal) . '. Segera selesaikan pembayaran Anda.',
            '/checkout/payment/' . $orderNumber
        );

        return [
            'order_id'     => $orderId,
            'order_number' => $orderNumber,
            'grand_total'  => $grandTotal,
            'payment'      => $payInfo,
        ];
    }
}
