<?php

namespace App\Controllers\Seller;

use App\Controllers\BaseController;
use App\Models\StoreModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class SellerBaseController extends BaseController
{
    protected array $store = [];
    protected int $storeId = 0;
    protected int $sellerUserId = 0;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->sellerUserId = (int) session()->get('user_id');
        $storeRow           = (new StoreModel())->findByUserId($this->sellerUserId);

        if ($storeRow) {
            $this->store   = $storeRow;
            $this->storeId = (int) $storeRow['id'];
            session()->set([
                'store_id'           => $this->storeId,
                'store_name'         => $storeRow['store_name'],
                'store_verification' => $storeRow['verification_status'],
            ]);
        }
    }

    protected function requireStore()
    {
        if ($this->storeId <= 0) {
            return redirect()->to('/register/seller')->with('warning', 'Silakan lengkapi pendaftaran toko Anda terlebih dahulu.');
        }
        return null;
    }

    protected function assertOwnProduct(int $productId): array
    {
        $db   = \Config\Database::connect();
        $prod = $db->table('products')
            ->where('id', $productId)
            ->where('store_id', $this->storeId)
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $prod) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan atau bukan milik toko Anda.');
        }
        return $prod;
    }
}
