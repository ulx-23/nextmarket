<?php

namespace App\Controllers;

use App\Libraries\CheckoutService;

class CartController extends BaseController
{
    public function index(): string
    {
        $userId = (int) session()->get('user_id');
        $groups = $this->getGroupedCart($userId);

        $selectedSubtotal = 0.0;
        $selectedCount    = 0;
        $allSelected      = ! empty($groups);

        foreach ($groups as $g) {
            foreach ($g['items'] as $it) {
                if ((int) $it['is_selected'] === 1) {
                    $selectedSubtotal += (float) $it['line_subtotal'];
                    $selectedCount    += (int) $it['quantity'];
                } else {
                    $allSelected = false;
                }
            }
        }

        return view('cart/index', [
            'title'            => 'Keranjang Belanja',
            'groups'           => $groups,
            'selectedSubtotal' => $selectedSubtotal,
            'selectedCount'    => $selectedCount,
            'allSelected'      => $allSelected,
        ]);
    }

    public function add()
    {
        $userId  = (int) session()->get('user_id');
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();

        $productId = (int) ($payload['product_id'] ?? 0);
        $variantId = ! empty($payload['variant_id']) ? (int) $payload['variant_id'] : null;
        $qty       = max(1, (int) ($payload['quantity'] ?? 1));

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $product = $db->table('products p')
            ->select('p.*, ss.user_id AS seller_user_id, ss.is_open, ss.verification_status')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->where('p.id', $productId)
            ->where('p.deleted_at IS NULL')
            ->where('p.status', 'active')
            ->where('p.moderation_status', 'approved')
            ->get()
            ->getRowArray();

        if (! $product) {
            return $this->respondCartError('Produk tidak ditemukan atau tidak aktif.');
        }

        if ((int) $product['seller_user_id'] === $userId) {
            return $this->respondCartError('Anda tidak dapat membeli produk dari toko Anda sendiri.');
        }

        if ((int) $product['has_variants'] === 1 && $variantId === null) {
            $firstVar = $db->table('product_variants')->where('product_id', $productId)->where('is_active', 1)->get()->getRowArray();
            if ($firstVar) {
                $variantId = (int) $firstVar['id'];
            }
        }

        $stockBuilder = $db->table('product_stocks')->where('product_id', $productId);
        if ($variantId !== null) {
            $stockBuilder->where('variant_id', $variantId);
        } else {
            $stockBuilder->where('variant_id IS NULL');
        }
        $stockRow = $stockBuilder->get()->getRowArray();
        $avail    = (int) ($stockRow['stock'] ?? 0);

        if ($avail < $qty) {
            return $this->respondCartError('Stok produk tidak mencukupi (tersisa ' . $avail . ').');
        }

        $cart   = $this->ensureUserCart($userId);
        $cartId = (int) $cart['id'];

        $itemBuilder = $db->table('cart_items')->where('cart_id', $cartId)->where('product_id', $productId);
        if ($variantId !== null) {
            $itemBuilder->where('variant_id', $variantId);
        } else {
            $itemBuilder->where('variant_id IS NULL');
        }
        $existing = $itemBuilder->get()->getRowArray();

        if ($existing) {
            $newQty = min($avail, (int) $existing['quantity'] + $qty);
            $db->table('cart_items')->where('id', (int) $existing['id'])->update([
                'quantity'    => $newQty,
                'is_selected' => 1,
                'updated_at'  => $now,
            ]);
        } else {
            $db->table('cart_items')->insert([
                'cart_id'     => $cartId,
                'product_id'  => $productId,
                'variant_id'  => $variantId,
                'quantity'    => $qty,
                'is_selected' => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'     => 'ok',
                'message'    => 'Produk ditambahkan ke keranjang!',
                'cart_count' => nav_cart_count(),
            ]);
        }

        return redirect()->to('/cart')->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update()
    {
        $userId = (int) session()->get('user_id');
        $cart   = $this->ensureUserCart($userId);
        $db     = \Config\Database::connect();
        $now    = date('Y-m-d H:i:s');

        $action = (string) $this->request->getPost('action');

        if ($action === 'select_all') {
            $val = $this->request->getPost('checked') ? 1 : 0;
            $db->table('cart_items')->where('cart_id', (int) $cart['id'])->update(['is_selected' => $val, 'updated_at' => $now]);
            return redirect()->to('/cart');
        }

        $itemId = (int) $this->request->getPost('item_id');
        $item   = $db->table('cart_items')->where('id', $itemId)->where('cart_id', (int) $cart['id'])->get()->getRowArray();
        if (! $item) {
            return redirect()->to('/cart')->with('error', 'Item keranjang tidak ditemukan.');
        }

        if ($action === 'toggle_select') {
            $db->table('cart_items')->where('id', $itemId)->update([
                'is_selected' => (int) $item['is_selected'] === 1 ? 0 : 1,
                'updated_at'  => $now,
            ]);
            return redirect()->to('/cart');
        }

        $newQty = max(1, (int) $this->request->getPost('quantity'));
        $stB    = $db->table('product_stocks')->where('product_id', (int) $item['product_id']);
        if ($item['variant_id']) {
            $stB->where('variant_id', (int) $item['variant_id']);
        } else {
            $stB->where('variant_id IS NULL');
        }
        $stRow = $stB->get()->getRowArray();
        $avail = (int) ($stRow['stock'] ?? 0);

        if ($newQty > $avail) {
            return redirect()->to('/cart')->with('warning', 'Jumlah disesuaikan ke stok maksimum (' . $avail . ').');
        }

        $db->table('cart_items')->where('id', $itemId)->update([
            'quantity'   => $newQty,
            'updated_at' => $now,
        ]);

        return redirect()->to('/cart');
    }

    public function remove(int $itemId)
    {
        $userId = (int) session()->get('user_id');
        $cart   = $this->ensureUserCart($userId);

        \Config\Database::connect()->table('cart_items')
            ->where('id', $itemId)
            ->where('cart_id', (int) $cart['id'])
            ->delete();

        return redirect()->to('/cart')->with('success', 'Produk dihapus dari keranjang.');
    }

    public function getGroupedCart(int $userId, bool $selectedOnly = false): array
    {
        $cart = $this->ensureUserCart($userId);
        $db   = \Config\Database::connect();

        $builder = $db->table('cart_items ci')
            ->select('ci.*, p.name AS product_name, p.slug AS product_slug, p.base_price, p.discount_price, p.weight_gram, p.store_id,
                ss.store_name, ss.slug AS store_slug, ss.city AS store_city, ss.city_code AS store_city_code,
                pv.variant_name, pv.color, pv.size, pv.price AS variant_price, pv.discount_price AS variant_discount_price,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image')
            ->join('products p', 'p.id = ci.product_id')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->join('product_variants pv', 'pv.id = ci.variant_id', 'left')
            ->where('ci.cart_id', (int) $cart['id'])
            ->where('p.deleted_at IS NULL');

        if ($selectedOnly) {
            $builder->where('ci.is_selected', 1);
        }

        $rows   = $builder->orderBy('ss.id', 'ASC')->orderBy('ci.id', 'DESC')->get()->getResultArray();
        $groups = [];

        foreach ($rows as $row) {
            $pid   = (int) $row['product_id'];
            $flash = CheckoutService::getActiveFlashSalePrice($pid);

            if ($flash) {
                $unitPrice = (float) $flash['flash_price'];
            } elseif (! empty($row['variant_id'])) {
                $vp        = (float) $row['variant_price'];
                $vd        = (float) ($row['variant_discount_price'] ?? 0);
                $unitPrice = ($vd > 0 && $vd < $vp) ? $vd : $vp;
            } else {
                $unitPrice = effective_price($row);
            }

            $stB = $db->table('product_stocks')->where('product_id', $pid);
            if ($row['variant_id']) {
                $stB->where('variant_id', (int) $row['variant_id']);
            } else {
                $stB->where('variant_id IS NULL');
            }
            $stRow = $stB->get()->getRowArray();

            $row['unit_price']    = $unitPrice;
            $row['stock']         = (int) ($stRow['stock'] ?? 0);
            $row['line_subtotal'] = round($unitPrice * (int) $row['quantity'], 2);

            $sid = (int) $row['store_id'];
            if (! isset($groups[$sid])) {
                $groups[$sid] = [
                    'store_id'        => $sid,
                    'store_name'      => $row['store_name'],
                    'store_slug'      => $row['store_slug'],
                    'store_city'      => $row['store_city'],
                    'store_city_code' => $row['store_city_code'] ?: 'CGK',
                    'subtotal'        => 0.0,
                    'total_weight'    => 0,
                    'items'           => [],
                ];
            }

            $groups[$sid]['subtotal']     += $row['line_subtotal'];
            $groups[$sid]['total_weight'] += ((int) $row['weight_gram'] * (int) $row['quantity']);
            $groups[$sid]['items'][]       = $row;
        }

        return $groups;
    }

    private function ensureUserCart(int $userId): array
    {
        $db   = \Config\Database::connect();
        $cart = $db->table('carts')->where('user_id', $userId)->get()->getRowArray();
        if (! $cart) {
            $now = date('Y-m-d H:i:s');
            $db->table('carts')->insert(['user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            $cart = $db->table('carts')->where('user_id', $userId)->get()->getRowArray();
        }
        return $cart;
    }

    private function respondCartError(string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => $message]);
        }
        return redirect()->back()->with('error', $message);
    }
}
