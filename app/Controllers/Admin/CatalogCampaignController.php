<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AuditService;
use App\Libraries\NotificationService;
use App\Models\CategoryModel;
use App\Models\VoucherModel;

class CatalogCampaignController extends BaseController
{
    public function categories(): string
    {
        $cats = \Config\Database::connect()->table('categories c')
            ->select('c.*, COUNT(p.id) AS product_count')
            ->join('products p', 'p.category_id = c.id AND p.deleted_at IS NULL', 'left')
            ->groupBy('c.id')
            ->orderBy('c.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/categories', [
            'title'      => 'Manajemen Kategori Dinamis',
            'categories' => $cats,
        ]);
    }

    public function saveCategory()
    {
        $id   = (int) $this->request->getPost('id');
        $name = trim((string) $this->request->getPost('name'));
        if (strlen($name) < 2) {
            return redirect()->back()->with('error', 'Nama kategori minimal 2 karakter.');
        }

        $cm   = new CategoryModel();
        $data = [
            'name'        => $name,
            'icon'        => trim((string) ($this->request->getPost('icon') ?: 'bi-grid')),
            'description' => trim((string) $this->request->getPost('description')),
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 10),
        ];

        if ($id > 0) {
            $cm->update($id, $data);
            AuditService::log('admin_update_category', 'categories', $id, 'Admin mengubah kategori: ' . $name);
        } else {
            $data['slug']      = (url_title($name, '-', true) ?: 'kategori') . '-' . rand(10, 99);
            $data['is_active'] = 1;
            $newId             = (int) $cm->insert($data, true);
            AuditService::log('admin_create_category', 'categories', $newId, 'Admin menambah kategori: ' . $name);
        }

        return redirect()->to('/admin/categories')->with('success', 'Kategori berhasil disimpan.');
    }

    public function toggleCategory(int $id)
    {
        $cm  = new CategoryModel();
        $cat = $cm->find($id);
        if ($cat) {
            $cm->update($id, ['is_active' => (int) $cat['is_active'] === 1 ? 0 : 1]);
        }
        return redirect()->back()->with('success', 'Status kategori diperbarui.');
    }

    public function products(): string
    {
        $mod = trim((string) $this->request->getGet('mod'));
        $q   = trim((string) $this->request->getGet('q'));
        $db  = \Config\Database::connect();

        $builder = $db->table('products p')
            ->select('p.*, c.name AS category_name, ss.store_name,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC LIMIT 1) AS primary_image')
            ->join('categories c', 'c.id = p.category_id')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->where('p.deleted_at IS NULL');

        if ($mod !== '') {
            $builder->where('p.moderation_status', $mod);
        }
        if ($q !== '') {
            $builder->like('p.name', $q);
        }

        $products = $builder->orderBy('p.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('admin/products', [
            'title'     => 'Manajemen & Moderasi Produk',
            'products'  => $products,
            'activeMod' => $mod,
            'q'         => $q,
        ]);
    }

    public function moderateProduct(int $id)
    {
        $action = (string) $this->request->getPost('action'); // approved, rejected, toggle_featured
        $note   = trim((string) $this->request->getPost('moderation_note'));
        $db     = \Config\Database::connect();

        $prod = $db->table('products p')
            ->select('p.*, ss.user_id AS seller_user_id')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if (! $prod) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        if ($action === 'toggle_featured') {
            $db->table('products')->where('id', $id)->update([
                'is_featured' => (int) $prod['is_featured'] === 1 ? 0 : 1,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
            return redirect()->back()->with('success', 'Status Produk Pilihan diperbarui.');
        }

        if (in_array($action, ['approved', 'rejected'], true)) {
            $db->table('products')->where('id', $id)->update([
                'moderation_status' => $action,
                'moderation_note'   => $note ?: null,
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);

            NotificationService::notify(
                (int) $prod['seller_user_id'],
                'product_moderation',
                'Moderasi Produk: ' . $prod['name'],
                'Status moderasi produk Anda kini: ' . strtoupper($action) . ($note ? ' (' . $note . ')' : ''),
                '/seller/products'
            );

            AuditService::log('admin_moderate_product', 'products', $id, 'Moderasi produk #' . $id . ' => ' . $action);
        }

        return redirect()->back()->with('success', 'Moderasi produk berhasil disimpan.');
    }

    public function vouchers(): string
    {
        $db       = \Config\Database::connect();
        $vouchers = $db->table('vouchers v')
            ->select('v.*, ss.store_name')
            ->join('seller_stores ss', 'ss.id = v.store_id', 'left')
            ->orderBy('v.id', 'DESC')
            ->get()
            ->getResultArray();

        $flashSales = $db->table('flash_sales')->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($flashSales as &$fs) {
            $fs['items'] = $db->table('flash_sale_products fsp')
                ->select('fsp.*, p.name AS product_name, p.base_price')
                ->join('products p', 'p.id = fsp.product_id')
                ->where('fsp.flash_sale_id', (int) $fs['id'])
                ->get()
                ->getResultArray();
        }
        unset($fs);

        $allProducts = $db->table('products')
            ->select('id, name, base_price')
            ->where('status', 'active')
            ->where('deleted_at IS NULL')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/vouchers', [
            'title'       => 'Manajemen Voucher Marketplace & Flash Sale',
            'vouchers'    => $vouchers,
            'flashSales'  => $flashSales,
            'allProducts' => $allProducts,
        ]);
    }

    public function saveVoucher()
    {
        $rules = [
            'code'           => 'required|alpha_numeric|min_length[4]|max_length[40]|is_unique[vouchers.code]',
            'name'           => 'required|min_length[4]',
            'discount_type'  => 'required|in_list[percentage,fixed,free_shipping]',
            'discount_value' => 'required|numeric|greater_than[0]',
            'min_purchase'   => 'required|numeric',
            'quota'          => 'required|is_natural_no_zero',
            'end_at'         => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        (new VoucherModel())->insert([
            'store_id'       => null,
            'code'           => $code,
            'name'           => trim((string) $this->request->getPost('name')),
            'description'    => trim((string) $this->request->getPost('description')),
            'scope'          => 'marketplace',
            'discount_type'  => (string) $this->request->getPost('discount_type'),
            'discount_value' => (float) $this->request->getPost('discount_value'),
            'min_purchase'   => (float) $this->request->getPost('min_purchase'),
            'max_discount'   => $this->request->getPost('max_discount') ? (float) $this->request->getPost('max_discount') : null,
            'quota'          => (int) $this->request->getPost('quota'),
            'per_user_limit' => max(1, (int) ($this->request->getPost('per_user_limit') ?: 2)),
            'start_at'       => date('Y-m-d H:i:s'),
            'end_at'         => date('Y-m-d 23:59:59', strtotime((string) $this->request->getPost('end_at'))),
            'is_active'      => 1,
        ]);

        AuditService::log('admin_create_voucher', 'vouchers', null, 'Admin membuat voucher marketplace: ' . $code);

        return redirect()->to('/admin/vouchers')->with('success', 'Voucher Marketplace ' . $code . ' berhasil diterbitkan!');
    }

    public function toggleVoucher(int $id)
    {
        $vm = new VoucherModel();
        $v  = $vm->find($id);
        if ($v) {
            $vm->update($id, ['is_active' => (int) $v['is_active'] === 1 ? 0 : 1]);
        }
        return redirect()->back()->with('success', 'Status voucher diperbarui.');
    }

    public function addFlashSaleProduct()
    {
        $fsId       = (int) $this->request->getPost('flash_sale_id');
        $prodId     = (int) $this->request->getPost('product_id');
        $flashPrice = (float) $this->request->getPost('flash_price');
        $quota      = max(1, (int) $this->request->getPost('quota'));

        if ($fsId > 0 && $prodId > 0 && $flashPrice > 0) {
            \Config\Database::connect()->table('flash_sale_products')->insert([
                'flash_sale_id' => $fsId,
                'product_id'    => $prodId,
                'flash_price'   => $flashPrice,
                'quota'         => $quota,
                'sold'          => 0,
                'is_active'     => 1,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->back()->with('success', 'Produk berhasil ditambahkan ke kampanye Flash Sale!');
    }

    public function banners(): string
    {
        $banners = \Config\Database::connect()->table('banners')->orderBy('position', 'ASC')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        return view('admin/banners', [
            'title'   => 'Manajemen Banner & Kampanye',
            'banners' => $banners,
        ]);
    }

    public function saveBanner()
    {
        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Judul banner wajib diisi.');
        }

        $now = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('banners')->insert([
            'title'       => $title,
            'subtitle'    => trim((string) $this->request->getPost('subtitle')),
            'badge_text'  => trim((string) $this->request->getPost('badge_text')),
            'link_url'    => trim((string) ($this->request->getPost('link_url') ?: '/products')),
            'cta_text'    => trim((string) ($this->request->getPost('cta_text') ?: 'Belanja Sekarang')),
            'position'    => $this->request->getPost('position') === 'promo' ? 'promo' : 'hero',
            'bg_gradient' => trim((string) ($this->request->getPost('bg_gradient') ?: 'linear-gradient(135deg, #172033 0%, #F4511E 100%)')),
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 1),
            'is_active'   => 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        AuditService::log('admin_create_banner', 'banners', null, 'Admin menambah banner: ' . $title);

        return redirect()->to('/admin/banners')->with('success', 'Banner kampanye berhasil ditambahkan!');
    }

    public function toggleBanner(int $id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('banners')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $db->table('banners')->where('id', $id)->update(['is_active' => (int) $row['is_active'] === 1 ? 0 : 1]);
        }
        return redirect()->back()->with('success', 'Status banner diperbarui.');
    }

    public function deleteBanner(int $id)
    {
        \Config\Database::connect()->table('banners')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Banner dihapus.');
    }
}
