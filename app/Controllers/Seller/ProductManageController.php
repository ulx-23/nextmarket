<?php

namespace App\Controllers\Seller;

use App\Libraries\AuditService;
use App\Libraries\UploadService;
use App\Models\CategoryModel;
use App\Models\ProductModel;

class ProductManageController extends SellerBaseController
{
    public function index()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $q  = trim((string) $this->request->getGet('q'));
        $db = \Config\Database::connect();

        $builder = $db->table('products p')
            ->select('p.*, c.name AS category_name,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image,
                (SELECT COALESCE(SUM(ps.stock), 0) FROM product_stocks ps WHERE ps.product_id = p.id) AS total_stock')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.store_id', $this->storeId)
            ->where('p.deleted_at IS NULL');

        if ($q !== '') {
            $builder->groupStart()->like('p.name', $q)->orLike('p.sku', $q)->groupEnd();
        }

        $products = $builder->orderBy('p.id', 'DESC')->get()->getResultArray();

        return view('seller/products_index', [
            'title'    => 'Produk & Stok Toko',
            'store'    => $this->store,
            'products' => $products,
            'q'        => $q,
        ]);
    }

    public function create()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        return view('seller/product_form', [
            'title'      => 'Tambah Produk Baru',
            'store'      => $this->store,
            'categories' => (new CategoryModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll(),
            'product'    => null,
            'images'     => [],
            'variants'   => [],
            'baseStock'  => 10,
            'specsText'  => '',
        ]);
    }

    public function store()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $rules = [
            'name'        => 'required|min_length[4]|max_length[220]',
            'category_id' => 'required|is_natural_no_zero',
            'sku'         => 'required|max_length[80]',
            'base_price'  => 'required|numeric|greater_than[0]',
            'weight_gram' => 'required|is_natural_no_zero',
            'description' => 'required|min_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $name          = trim((string) $this->request->getPost('name'));
        $slug          = (url_title($name, '-', true) ?: 'produk') . '-' . substr(md5(uniqid((string) $this->storeId, true)), 0, 6);
        $basePrice     = (float) $this->request->getPost('base_price');
        $discPriceRaw  = $this->request->getPost('discount_price');
        $discountPrice = ($discPriceRaw !== '' && (float) $discPriceRaw > 0 && (float) $discPriceRaw < $basePrice) ? (float) $discPriceRaw : null;

        $specsJson   = $this->parseSpecsText((string) $this->request->getPost('specs_text'));
        $varColors   = (array) $this->request->getPost('variant_color');
        $varSizes    = (array) $this->request->getPost('variant_size');
        $varSkus     = (array) $this->request->getPost('variant_sku');
        $varPrices   = (array) $this->request->getPost('variant_price');
        $varStocks   = (array) $this->request->getPost('variant_stock');

        $validVariants = [];
        foreach ($varColors as $idx => $col) {
            $c = trim((string) $col);
            $s = trim((string) ($varSizes[$idx] ?? ''));
            if ($c === '' && $s === '') {
                continue;
            }
            $validVariants[] = [
                'color' => $c ?: null,
                'size'  => $s ?: null,
                'sku'   => trim((string) ($varSkus[$idx] ?? '')) ?: (trim((string) $this->request->getPost('sku')) . '-V' . ($idx + 1) . '-' . rand(10, 99)),
                'price' => (float) ($varPrices[$idx] ?? $basePrice) ?: $basePrice,
                'stock' => max(0, (int) ($varStocks[$idx] ?? 0)),
            ];
        }

        // Validate uploaded images before DB transaction
        $uploadedPaths = [];
        $files         = $this->request->getFileMultiple('images');
        if ($files) {
            foreach ($files as $file) {
                if ($file->isValid() && ! $file->hasMoved()) {
                    $up = UploadService::uploadImage($file, 'products', 4096);
                    if (! $up['ok']) {
                        return redirect()->back()->withInput()->with('error', $up['error']);
                    }
                    $uploadedPaths[] = $up['path'];
                }
            }
        }

        $db->transException(true)->transStart();

        $productModel = new ProductModel();
        $productId    = (int) $productModel->insert([
            'store_id'          => $this->storeId,
            'category_id'       => (int) $this->request->getPost('category_id'),
            'name'              => $name,
            'slug'              => $slug,
            'sku'               => trim((string) $this->request->getPost('sku')),
            'short_description' => mb_substr(trim((string) $this->request->getPost('short_description')), 0, 300),
            'description'       => (string) $this->request->getPost('description'),
            'specifications'    => $specsJson,
            'base_price'        => $basePrice,
            'discount_price'    => $discountPrice,
            'weight_gram'       => max(50, (int) $this->request->getPost('weight_gram')),
            'min_order'         => 1,
            'has_variants'      => ! empty($validVariants) ? 1 : 0,
            'status'            => $this->request->getPost('status') === 'draft' ? 'draft' : 'active',
            'moderation_status' => $this->store['verification_status'] === 'approved' ? 'approved' : 'pending',
            'meta_title'        => $name . ' | NEXTMARKET',
            'meta_description'  => mb_substr(trim((string) $this->request->getPost('short_description')) ?: $name, 0, 250),
        ], true);

        foreach ($uploadedPaths as $i => $path) {
            $db->table('product_images')->insert([
                'product_id' => $productId,
                'image_path' => $path,
                'is_primary' => $i === 0 ? 1 : 0,
                'sort_order' => $i + 1,
                'created_at' => $now,
            ]);
        }

        if (! empty($validVariants)) {
            foreach ($validVariants as $v) {
                $db->table('product_variants')->insert([
                    'product_id'     => $productId,
                    'sku'            => $v['sku'],
                    'color'          => $v['color'],
                    'size'           => $v['size'],
                    'variant_name'   => trim(($v['color'] ?? '') . ' ' . ($v['size'] ?? '')),
                    'price'          => $v['price'],
                    'discount_price' => $discountPrice && $discountPrice < $v['price'] ? $discountPrice : null,
                    'weight_gram'    => max(50, (int) $this->request->getPost('weight_gram')),
                    'is_active'      => 1,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                $vid = (int) $db->insertID();
                $db->table('product_stocks')->insert([
                    'product_id'          => $productId,
                    'variant_id'          => $vid,
                    'stock'               => $v['stock'],
                    'reserved_stock'      => 0,
                    'low_stock_threshold' => 5,
                    'updated_at'          => $now,
                ]);
            }
        } else {
            $db->table('product_stocks')->insert([
                'product_id'          => $productId,
                'variant_id'          => null,
                'stock'               => max(0, (int) $this->request->getPost('stock')),
                'reserved_stock'      => 0,
                'low_stock_threshold' => 5,
                'updated_at'          => $now,
            ]);
        }

        $db->transComplete();

        AuditService::log('seller_create_product', 'products', $productId, 'Seller menambahkan produk: ' . $name);

        return redirect()->to('/seller/products')->with('success', 'Produk "' . $name . '" berhasil ditambahkan!');
    }

    public function edit(int $id)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $product = $this->assertOwnProduct($id);
        $db      = \Config\Database::connect();

        $images = $db->table('product_images')
            ->where('product_id', $id)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $variants = $db->table('product_variants pv')
            ->select('pv.*, COALESCE(ps.stock, 0) AS stock')
            ->join('product_stocks ps', 'ps.variant_id = pv.id AND ps.product_id = pv.product_id', 'left')
            ->where('pv.product_id', $id)
            ->where('pv.is_active', 1)
            ->get()
            ->getResultArray();

        $baseStockRow = $db->table('product_stocks')
            ->where('product_id', $id)
            ->where('variant_id IS NULL')
            ->get()
            ->getRowArray();

        $specsText = '';
        if (! empty($product['specifications'])) {
            $arr = json_decode($product['specifications'], true);
            if (is_array($arr)) {
                $lines = [];
                foreach ($arr as $k => $v) {
                    $lines[] = $k . ': ' . $v;
                }
                $specsText = implode("\n", $lines);
            }
        }

        return view('seller/product_form', [
            'title'      => 'Edit Produk — ' . $product['name'],
            'store'      => $this->store,
            'categories' => (new CategoryModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll(),
            'product'    => $product,
            'images'     => $images,
            'variants'   => $variants,
            'baseStock'  => (int) ($baseStockRow['stock'] ?? 0),
            'specsText'  => $specsText,
        ]);
    }

    public function update(int $id)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $existing = $this->assertOwnProduct($id);

        $rules = [
            'name'        => 'required|min_length[4]|max_length[220]',
            'category_id' => 'required|is_natural_no_zero',
            'sku'         => 'required|max_length[80]',
            'base_price'  => 'required|numeric|greater_than[0]',
            'weight_gram' => 'required|is_natural_no_zero',
            'description' => 'required|min_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db            = \Config\Database::connect();
        $now           = date('Y-m-d H:i:s');
        $basePrice     = (float) $this->request->getPost('base_price');
        $discPriceRaw  = $this->request->getPost('discount_price');
        $discountPrice = ($discPriceRaw !== '' && (float) $discPriceRaw > 0 && (float) $discPriceRaw < $basePrice) ? (float) $discPriceRaw : null;

        $uploadedPaths = [];
        $files         = $this->request->getFileMultiple('images');
        if ($files) {
            foreach ($files as $file) {
                if ($file->isValid() && ! $file->hasMoved()) {
                    $up = UploadService::uploadImage($file, 'products', 4096);
                    if (! $up['ok']) {
                        return redirect()->back()->withInput()->with('error', $up['error']);
                    }
                    $uploadedPaths[] = $up['path'];
                }
            }
        }

        $db->transException(true)->transStart();

        (new ProductModel())->update($id, [
            'category_id'       => (int) $this->request->getPost('category_id'),
            'name'              => trim((string) $this->request->getPost('name')),
            'sku'               => trim((string) $this->request->getPost('sku')),
            'short_description' => mb_substr(trim((string) $this->request->getPost('short_description')), 0, 300),
            'description'       => (string) $this->request->getPost('description'),
            'specifications'    => $this->parseSpecsText((string) $this->request->getPost('specs_text')),
            'base_price'        => $basePrice,
            'discount_price'    => $discountPrice,
            'weight_gram'       => max(50, (int) $this->request->getPost('weight_gram')),
            'status'            => $this->request->getPost('status') === 'inactive' ? 'inactive' : ($this->request->getPost('status') === 'draft' ? 'draft' : 'active'),
        ]);

        // Append newly uploaded images
        $hasImg = $db->table('product_images')->where('product_id', $id)->countAllResults() > 0;
        foreach ($uploadedPaths as $idx => $path) {
            $db->table('product_images')->insert([
                'product_id' => $id,
                'image_path' => $path,
                'is_primary' => (! $hasImg && $idx === 0) ? 1 : 0,
                'sort_order' => $idx + 10,
                'created_at' => $now,
            ]);
        }

        // Update existing variant stocks/prices or single stock
        $existingVarIds = (array) $this->request->getPost('existing_variant_id');
        $varPrices      = (array) $this->request->getPost('variant_price');
        $varStocks      = (array) $this->request->getPost('variant_stock');

        if (! empty($existingVarIds)) {
            foreach ($existingVarIds as $idx => $vidRaw) {
                $vid = (int) $vidRaw;
                if ($vid > 0) {
                    $vp = (float) ($varPrices[$idx] ?? $basePrice) ?: $basePrice;
                    $vs = max(0, (int) ($varStocks[$idx] ?? 0));
                    $db->table('product_variants')->where('id', $vid)->where('product_id', $id)->update([
                        'price'          => $vp,
                        'discount_price' => ($discountPrice && $discountPrice < $vp) ? $discountPrice : null,
                        'updated_at'     => $now,
                    ]);
                    $db->table('product_stocks')->where('product_id', $id)->where('variant_id', $vid)->update([
                        'stock'      => $vs,
                        'updated_at' => $now,
                    ]);
                }
            }
        } elseif ((int) $existing['has_variants'] === 0) {
            $newStock = max(0, (int) $this->request->getPost('stock'));
            $existsSt = $db->table('product_stocks')->where('product_id', $id)->where('variant_id IS NULL')->get()->getRowArray();
            if ($existsSt) {
                $db->table('product_stocks')->where('id', (int) $existsSt['id'])->update(['stock' => $newStock, 'updated_at' => $now]);
            } else {
                $db->table('product_stocks')->insert(['product_id' => $id, 'variant_id' => null, 'stock' => $newStock, 'updated_at' => $now]);
            }
        }

        $db->transComplete();

        AuditService::log('seller_update_product', 'products', $id, 'Seller memperbarui produk #' . $id);

        return redirect()->to('/seller/products')->with('success', 'Perubahan produk berhasil disimpan!');
    }

    public function delete(int $id)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $prod = $this->assertOwnProduct($id);
        (new ProductModel())->delete($id);

        AuditService::log('seller_delete_product', 'products', $id, 'Seller menghapus produk: ' . $prod['name']);

        return redirect()->to('/seller/products')->with('success', 'Produk berhasil dihapus.');
    }

    private function parseSpecsText(string $text): ?string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text));
        $out   = [];
        foreach ($lines as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                if (trim($k) !== '' && trim($v) !== '') {
                    $out[trim($k)] = trim($v);
                }
            }
        }
        return ! empty($out) ? json_encode($out, JSON_UNESCAPED_UNICODE) : null;
    }
}
