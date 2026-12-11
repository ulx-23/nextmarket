<?php

namespace Tests\Feature;

use App\Database\Seeds\MasterSeeder;
use App\Libraries\CheckoutService;
use App\Libraries\FinancialLedgerService;
use App\Libraries\MidtransService;
use App\Libraries\VoucherService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Comprehensive End-to-End Integration & Security Test Suite for NEXTMARKET
 * Covers PRD Section 23: Auth, RBAC, IDOR, Product CRUD, Search, Cart, Multi-Seller Checkout,
 * Midtrans Webhook Signature, Shipping, Escrow/Commission/Ledger, Chat, Vouchers, Reviews,
 * Refunds, Withdrawals, and Admin/Seller/Buyer Dashboards.
 *
 * @internal
 */
final class NextMarketFullStackTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seedOnce    = false;
    protected $seed        = MasterSeeder::class;

    private function authSession(int $userId, string $role, ?int $storeId = null, ?string $storeName = null): array
    {
        return [
            'is_logged_in'    => true,
            'user_id'         => $userId,
            'user_name'       => 'Test ' . ucfirst($role),
            'user_email'      => $role . '@nextmarket.id',
            'user_role'       => $role,
            'store_id'        => $storeId,
            'store_name'      => $storeName,
            csrf_token()      => csrf_hash(),
        ];
    }

    private function withCsrf(array $data = []): array
    {
        $data[csrf_token()] = csrf_hash();
        return $data;
    }

    public function testStorefrontCatalogSearchAndSeoEndpoints(): void
    {
        // Homepage
        $home = $this->get('/');
        $home->assertOK();
        $home->assertSee('NEXT');
        $home->assertSee('Kategori Pilihan');
        $home->assertSee('NovaPhone X15 Pro');

        // Catalog Search & Filtering
        $catalog = $this->get('/products?q=NovaPhone&min_price=1000000&in_stock=1&sort=price_asc');
        $catalog->assertOK();
        $catalog->assertSee('NovaPhone X15 Pro');

        // Live Search Autocomplete API
        $live = $this->get('/api/search/live?q=Kopi');
        $live->assertOK();
        $json = json_decode($live->getJSON(), true);
        $this->assertSame('ok', $json['status']);
        $this->assertNotEmpty($json['products']);

        // Category, Store & Product Detail Page
        $this->get('/category/smartphone')->assertOK();
        $this->get('/store/nusantara-tech-official')->assertOK();
        $detail = $this->get('/product/novaphone-x15-pro-5g-nfc-256gb');
        $detail->assertOK();
        $detail->assertSee('Titanium Black');

        // Sitemap & Robots.txt
        $this->get('/sitemap.xml')->assertOK();
        $this->get('/robots.txt')->assertOK();
    }

    public function testCsrfProtectionBlocksUnauthenticatedForgedPost(): void
    {
        $this->expectException(SecurityException::class);
        $this->post('/login', [
            'email'    => 'buyer@nextmarket.id',
            'password' => 'Buyer@123',
        ]);
    }

    public function testBuyerRegistrationLoginAndLogoutFlow(): void
    {
        $sess = [csrf_token() => csrf_hash()];

        // Register new buyer
        $reg = $this->withSession($sess)->post('/register', $this->withCsrf([
            'name'             => 'Andi Wijaya',
            'email'            => 'andi.baru@nextmarket.id',
            'phone'            => '081299887766',
            'password'         => 'Rahasia@123',
            'password_confirm' => 'Rahasia@123',
        ]));
        $reg->assertRedirectTo('/');
        $this->seeInDatabase('users', ['email' => 'andi.baru@nextmarket.id']);

        // Login existing buyer
        $sess2 = [csrf_token() => csrf_hash()];
        $login = $this->withSession($sess2)->post('/login', $this->withCsrf([
            'email'    => 'buyer@nextmarket.id',
            'password' => 'Buyer@123',
        ]));
        $login->assertRedirectTo('/');

        // Logout
        $logout = $this->withSession($this->authSession(6, 'buyer'))->post('/logout', $this->withCsrf());
        $logout->assertRedirectTo('/login');
    }

    public function testRoleBasedAccessControlPermissions(): void
    {
        $buyerSess   = $this->authSession(6, 'buyer');
        $seller1Sess = $this->authSession(2, 'seller', 1, 'Nusantara Tech Official');
        $adminSess   = $this->authSession(1, 'admin');

        // Buyer cannot access Seller Center or Admin Panel
        $this->withSession($buyerSess)->get('/seller/dashboard')->assertRedirectTo('/');
        $this->withSession($buyerSess)->get('/admin/dashboard')->assertRedirectTo('/');

        // Seller cannot access Admin Panel
        $this->withSession($seller1Sess)->get('/admin/dashboard')->assertRedirectTo('/');

        // Seller 1 (Store 1) can access own dashboard & own product #1
        $this->withSession($seller1Sess)->get('/seller/dashboard')->assertOK();
        $this->withSession($seller1Sess)->get('/seller/products/edit/1')->assertOK();

        // Admin can access Admin Control Panel
        $this->withSession($adminSess)->get('/admin/dashboard')->assertOK();
    }

    public function testSellerAntiIdorBlocksCrossStoreProductAccess(): void
    {
        $seller1Sess = $this->authSession(2, 'seller', 1, 'Nusantara Tech Official');

        // Product #6 belongs to Store #2 (Arunika Fashion), NOT Store #1
        $this->expectException(PageNotFoundException::class);
        $this->withSession($seller1Sess)->get('/seller/products/edit/6');
    }

    public function testSellerProductCrudWithVariantsAndStock(): void
    {
        $seller1Sess = $this->authSession(2, 'seller', 1, 'Nusantara Tech Official');

        $create = $this->withSession($seller1Sess)->post('/seller/products/store', $this->withCsrf([
            'name'              => 'Mechanical Keyboard Wireless RGB Hot-Swap',
            'category_id'       => '11',
            'sku'               => 'NT-KB-900',
            'short_description' => 'Keyboard mekanikal gasket mount 3-mode wireless.',
            'description'       => 'Keyboard mekanikal premium dengan baterai 4000mAh dan switch tactile.',
            'specs_text'        => "Switch: Tactile Brown\nKoneksi: 2.4GHz / BT / Type-C",
            'base_price'        => '850000',
            'discount_price'    => '725000',
            'weight_gram'       => '950',
            'status'            => 'active',
            'variant_color'     => ['Carbon Black', 'Retro White'],
            'variant_size'      => ['75%', '75%'],
            'variant_sku'       => ['NT-KB-900-BLK', 'NT-KB-900-WHT'],
            'variant_price'     => ['850000', '875000'],
            'variant_stock'     => ['15', '10'],
        ]));

        $create->assertRedirectTo('/seller/products');
        $this->seeInDatabase('products', ['sku' => 'NT-KB-900', 'store_id' => 1, 'has_variants' => 1]);
        $this->seeInDatabase('product_variants', ['sku' => 'NT-KB-900-BLK']);
    }

    public function testMultiSellerCartCheckoutWebhookEscrowShippingReviewRefundAndWithdrawal(): void
    {
        // 1. Add item from Store 1 (Product 4: PulseFit Smartwatch, stock 35) & Store 2 (Product 8: LumiGlow Serum, stock 85)
        $add1 = $this->withSession($this->authSession(6, 'buyer'))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/cart/add', $this->withCsrf(['product_id' => '4', 'quantity' => '1']));
        $add1->assertOK();

        $add2 = $this->withSession($this->authSession(6, 'buyer'))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/cart/add', $this->withCsrf(['product_id' => '8', 'quantity' => '2']));
        $add2->assertOK();

        // 2. Validate Marketplace & Store Vouchers on backend
        $vCheck = VoucherService::validateAndCalculate('NEXTHEMAT10', 6, 900000, 24000);
        $this->assertTrue($vCheck['valid']);
        $this->assertEquals(75000.0, $vCheck['discount_amount']); // Capped at max_discount 75,000

        // 3. Execute Atomic Multi-Seller Checkout
        $checkoutResult = CheckoutService::processCheckout(
            6,
            1, // Buyer Budi's default Jakarta Selatan address
            [1 => 'jne:REG', 2 => 'jnt:EZ'],
            [1 => 'TECH25K'], // Store 1 voucher
            'NEXTONGKIR',     // Marketplace free shipping voucher
            [1 => 'Tolong bubble wrap tebal']
        );

        $orderId     = $checkoutResult['order_id'];
        $orderNumber = $checkoutResult['order_number'];

        // Verify Order split into 2 Sub-Orders (Store 1 & Store 2) and stock deducted atomically
        $db        = \Config\Database::connect();
        $subOrders = $db->table('sub_orders')->where('order_id', $orderId)->orderBy('store_id', 'ASC')->get()->getResultArray();
        $this->assertCount(2, $subOrders);

        $stockProd4 = $db->table('product_stocks')->where('product_id', 4)->get()->getRowArray();
        $this->assertSame(34, (int) $stockProd4['stock']); // 35 - 1 = 34

        // 4. Midtrans Webhook: Forged signature MUST be rejected with 403!
        $orderRow = $db->table('orders')->where('id', $orderId)->get()->getRowArray();
        $grossStr = number_format((float) $orderRow['grand_total'], 2, '.', '');

        $forgedWebhook = $this->withBodyFormat('json')->post('/api/webhook/midtrans', [
            'order_id'           => $orderNumber,
            'status_code'        => '200',
            'gross_amount'       => $grossStr,
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'signature_key'      => 'forged_invalid_signature_hash',
        ]);
        $forgedWebhook->assertStatus(403);

        // 5. Midtrans Webhook: Valid SHA-512 signature -> Marks paid & HOLDS funds in Escrow (NOT available_balance yet!)
        $balBefore = $db->table('seller_balances')->where('store_id', 1)->get()->getRowArray();
        $validSig  = MidtransService::generateSignatureForPayload($orderNumber, '200', $grossStr);

        $validWebhook = $this->withBodyFormat('json')->post('/api/webhook/midtrans', [
            'order_id'           => $orderNumber,
            'status_code'        => '200',
            'gross_amount'       => $grossStr,
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'payment_type'       => 'bca_va',
            'signature_key'      => $validSig,
        ]);
        $validWebhook->assertOK();

        $balAfterPay = $db->table('seller_balances')->where('store_id', 1)->get()->getRowArray();
        $sub1        = $db->table('sub_orders')->where('id', (int) $subOrders[0]['id'])->get()->getRowArray();

        $this->assertSame('held', $sub1['escrow_status']);
        $this->assertEquals(
            round((float) $balBefore['held_balance'] + (float) $sub1['seller_net_amount'], 2),
            (float) $balAfterPay['held_balance']
        );
        // Available balance MUST NOT increase until order completion!
        $this->assertEquals((float) $balBefore['available_balance'], (float) $balAfterPay['available_balance']);

        // 6. Seller 1 confirms, packs, and inputs tracking number (Resi)
        $sub1Num = $sub1['sub_order_number'];
        $this->withSession($this->authSession(2, 'seller', 1, 'Nusantara Tech Official'))
            ->post('/seller/orders/' . $sub1Num . '/confirm', $this->withCsrf())->assertRedirect();
        $this->withSession($this->authSession(2, 'seller', 1, 'Nusantara Tech Official'))
            ->post('/seller/orders/' . $sub1Num . '/ship', $this->withCsrf([
                'tracking_number' => 'JNE7788990011',
            ]))->assertRedirect();

        $this->seeInDatabase('shipments', ['sub_order_id' => (int) $sub1['id'], 'tracking_number' => 'JNE7788990011', 'status' => 'in_transit']);

        // 7. Buyer confirms Sub-Order 1 received -> Releases Escrow to Seller's available_balance & records Commission!
        $this->withSession($this->authSession(6, 'buyer'))
            ->post('/buyer/sub-orders/' . (int) $sub1['id'] . '/complete', $this->withCsrf())->assertRedirect();

        $balAfterComplete = $db->table('seller_balances')->where('store_id', 1)->get()->getRowArray();
        $this->assertEquals(
            round((float) $balBefore['available_balance'] + (float) $sub1['seller_net_amount'], 2),
            (float) $balAfterComplete['available_balance']
        );
        $this->seeInDatabase('marketplace_commissions', ['sub_order_id' => (int) $sub1['id'], 'status' => 'settled']);

        // 8. Buyer submits Verified Review on completed order item & Seller replies
        $item1 = $db->table('order_items')->where('sub_order_id', (int) $sub1['id'])->get()->getRowArray();
        $this->withSession($this->authSession(6, 'buyer'))->post('/buyer/reviews/submit', $this->withCsrf([
            'order_item_id' => (string) $item1['id'],
            'rating'        => '5',
            'comment'       => 'Smartwatch GPS sangat akurat dan pengiriman super cepat!',
        ]))->assertRedirect();

        $newRev = $db->table('reviews')->where('order_item_id', (int) $item1['id'])->get()->getRowArray();
        $this->assertNotNull($newRev);

        $this->withSession($this->authSession(2, 'seller', 1, 'Nusantara Tech Official'))
            ->post('/seller/reviews/reply/' . (int) $newRev['id'], $this->withCsrf([
                'seller_reply' => 'Terima kasih Kak atas kepercayaannya berbelanja di Nusantara Tech!',
            ]))->assertRedirect();

        // 9. Buyer files Refund on Sub-Order 2 (still in escrow) & Admin approves Refund -> Escrow reversed!
        $sub2 = $subOrders[1];
        $this->withSession($this->authSession(6, 'buyer'))->post('/buyer/disputes/submit', $this->withCsrf([
            'sub_order_id' => (string) $sub2['id'],
            'dispute_type' => 'refund',
            'reason'       => 'Kemasan penyok saat pengiriman',
            'description'  => 'Segel botol terbuka saat paket diterima, mohon pengembalian dana.',
        ]))->assertRedirectTo('/buyer/refunds');

        $refundRow = $db->table('refunds')->where('sub_order_id', (int) $sub2['id'])->get()->getRowArray();
        $this->assertNotNull($refundRow);

        $this->withSession($this->authSession(1, 'admin'))->post('/admin/disputes/refunds/' . (int) $refundRow['id'], $this->withCsrf([
            'action'     => 'approve',
            'admin_note' => 'Bukti valid, dana escrow dikembalikan ke pembeli.',
        ]))->assertRedirect();

        $this->seeInDatabase('sub_orders', ['id' => (int) $sub2['id'], 'escrow_status' => 'refunded']);

        // 10. Seller 1 requests Withdrawal & Admin approves Payout
        $wd = FinancialLedgerService::requestWithdrawal(1, 2, 200000);
        $this->seeInDatabase('seller_withdrawals', ['id' => $wd['id'], 'status' => 'pending']);

        $this->withSession($this->authSession(1, 'admin'))->post('/admin/finance/withdrawals/' . $wd['id'], $this->withCsrf([
            'action'         => 'paid',
            'reference_code' => 'BCA-TRF-998877',
        ]))->assertRedirect();

        $this->seeInDatabase('seller_withdrawals', ['id' => $wd['id'], 'status' => 'paid', 'reference_code' => 'BCA-TRF-998877']);
    }

    public function testChatAuthorizationAndMessaging(): void
    {
        // Stranger Buyer 2 MUST receive 403 Forbidden when polling Conversation #1
        $unauth = $this->withSession($this->authSession(7, 'buyer'))->get('/api/chat/1/messages');
        $unauth->assertStatus(403);

        // Participant Buyer 1 sends a message & Seller 1 reads it
        $send = $this->withSession($this->authSession(6, 'buyer'))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/api/chat/1/send', $this->withCsrf([
                'message_text' => 'Siap Kak, saya sudah checkout pesanan baru ya!',
            ]));
        $send->assertOK();

        $poll = $this->withSession($this->authSession(2, 'seller', 1, 'Nusantara Tech Official'))->get('/api/chat/1/messages');
        $poll->assertOK();
        $poll->assertSee('saya sudah checkout pesanan baru');
    }

    public function testAdminSellerVerificationReportsAndDashboards(): void
    {
        // Buyer Dashboard & Sub-Pages
        $this->withSession($this->authSession(6, 'buyer'))->get('/buyer/dashboard')->assertOK();
        $this->withSession($this->authSession(6, 'buyer'))->get('/buyer/wishlist')->assertOK();
        $this->withSession($this->authSession(6, 'buyer'))->get('/buyer/vouchers')->assertOK();
        $this->withSession($this->authSession(6, 'buyer'))->get('/buyer/notifications')->assertOK();

        // Admin verifies pending Store #4 (Karya Otomotif Prima)
        $verify = $this->withSession($this->authSession(1, 'admin'))->post('/admin/sellers/verify/4', $this->withCsrf([
            'decision'          => 'approved',
            'verification_note' => 'Dokumen KTP & Rekening BCA sesuai.',
        ]));
        $verify->assertRedirect();
        $this->seeInDatabase('seller_stores', ['id' => 4, 'verification_status' => 'approved']);

        // Admin Reports, Excel & PDF exports, Audit Logs
        $this->withSession($this->authSession(1, 'admin'))->get('/admin/reports')->assertOK();
        $this->withSession($this->authSession(1, 'admin'))->get('/admin/reports/export/excel')->assertOK();
        $this->withSession($this->authSession(1, 'admin'))->get('/admin/reports/export/pdf')->assertOK();
        $this->withSession($this->authSession(1, 'admin'))->get('/admin/audit-logs')->assertOK();
    }

    public function testSellerOnboardingApplicationFlow(): void
    {
        $sess = [csrf_token() => csrf_hash()];

        $res = $this->withSession($sess)->post('/register/seller', $this->withCsrf([
            'name'                => 'Farhan Maulana',
            'email'               => 'farhan.seller@nextmarket.id',
            'phone'               => '081377889900',
            'password'            => 'SellerBaru@123',
            'password_confirm'    => 'SellerBaru@123',
            'store_name'          => 'Farhan Digital Store',
            'tagline'             => 'Aksesoris Kamera & Audio Original',
            'city_code'           => 'BDO',
            'postal_code'         => '40132',
            'full_address'        => 'Jl. Dago Atas No. 77, Kota Bandung',
            'description'         => 'Toko perlengkapan fotografi resmi.',
            'document_number'     => '3273012203950001',
            'bank_name'           => 'MANDIRI',
            'bank_account_number' => '1310099887766',
            'bank_account_holder' => 'Farhan Maulana',
        ]));

        $res->assertRedirectTo('/seller/dashboard');
        $this->seeInDatabase('seller_stores', [
            'store_name'          => 'Farhan Digital Store',
            'verification_status' => 'pending',
        ]);
    }

    public function testExpiredPaymentWebhookRestoresLockedStockAtomically(): void
    {
        $db          = \Config\Database::connect();
        $beforeStock = (int) $db->table('product_stocks')->where('product_id', 10)->get()->getRowArray()['stock'];

        $this->withSession($this->authSession(6, 'buyer'))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->post('/cart/add', $this->withCsrf(['product_id' => '10', 'quantity' => '2']))
            ->assertOK();

        $checkout = CheckoutService::processCheckout(6, 1, [3 => 'jne:REG']);
        $midStock = (int) $db->table('product_stocks')->where('product_id', 10)->get()->getRowArray()['stock'];
        $this->assertSame($beforeStock - 2, $midStock);

        // Send valid Midtrans 'expire' webhook -> must cancel order and restore all 2 units of stock!
        $orderRow = $db->table('orders')->where('id', $checkout['order_id'])->get()->getRowArray();
        $grossStr = number_format((float) $orderRow['grand_total'], 2, '.', '');
        $sig      = MidtransService::generateSignatureForPayload($checkout['order_number'], '202', $grossStr);

        $this->withBodyFormat('json')->post('/api/webhook/midtrans', [
            'order_id'           => $checkout['order_number'],
            'status_code'        => '202',
            'gross_amount'       => $grossStr,
            'transaction_status' => 'expire',
            'signature_key'      => $sig,
        ])->assertOK();

        $afterStock = (int) $db->table('product_stocks')->where('product_id', 10)->get()->getRowArray()['stock'];
        $this->assertSame($beforeStock, $afterStock);
        $this->seeInDatabase('orders', ['id' => $checkout['order_id'], 'order_status' => 'cancelled', 'payment_status' => 'expired']);
    }

    public function testAdminCategoriesBannersVouchersAndSettingsManagement(): void
    {
        // Create Category
        $this->withSession($this->authSession(1, 'admin'))->post('/admin/categories/save', $this->withCsrf([
            'id'          => '0',
            'name'        => 'Perlengkapan Bayi',
            'icon'        => 'bi-balloon-heart',
            'sort_order'  => '15',
            'description' => 'Kebutuhan ibu dan bayi aman.',
        ]))->assertRedirectTo('/admin/categories');
        $this->seeInDatabase('categories', ['name' => 'Perlengkapan Bayi']);

        // Create Marketplace Voucher
        $this->withSession($this->authSession(1, 'admin'))->post('/admin/vouchers/save', $this->withCsrf([
            'code'           => 'GAJIAN30',
            'name'           => 'Promo Gajian 30 Ribu',
            'discount_type'  => 'fixed',
            'discount_value' => '30000',
            'min_purchase'   => '200000',
            'quota'          => '100',
            'end_at'         => date('Y-m-d', strtotime('+30 days')),
        ]))->assertRedirectTo('/admin/vouchers');
        $this->seeInDatabase('vouchers', ['code' => 'GAJIAN30', 'scope' => 'marketplace']);

        // Create Banner
        $this->withSession($this->authSession(1, 'admin'))->post('/admin/banners/save', $this->withCsrf([
            'title'      => 'Payday Super Sale',
            'subtitle'   => 'Diskon spesial akhir bulan',
            'position'   => 'hero',
            'badge_text' => 'PAYDAY',
            'link_url'   => '/products',
        ]))->assertRedirectTo('/admin/banners');
        $this->seeInDatabase('banners', ['title' => 'Payday Super Sale']);

        // Update Commission & Dynamic SMTP/OTP Settings
        $this->withSession($this->authSession(1, 'admin'))->post('/admin/settings', $this->withCsrf([
            'settings' => [
                'default_commission_rate'  => '6.00',
                'buyer_service_fee'        => '2500',
                'otp_registration_enabled' => '1',
                'smtp_host'                => 'smtp.gmail.com',
                'smtp_port'                => '587',
                'smtp_crypto'              => 'tls',
                'smtp_user'                => 'putriduyung231105@gmail.com',
            ],
        ]))->assertRedirectTo('/admin/settings');
        $this->seeInDatabase('settings', ['setting_key' => 'default_commission_rate', 'setting_value' => '6.00']);
        $this->seeInDatabase('settings', ['setting_key' => 'smtp_user', 'setting_value' => 'putriduyung231105@gmail.com']);
    }

    public function testDynamicSmtpOtpRegistrationAndPublicStoreVoucherPages(): void
    {
        // Public Official Store Directory & Voucher Center
        $this->get('/stores')->assertOK();
        $this->get('/vouchers')->assertOK();

        // Force OTP registration flow in test environment
        $db = \Config\Database::connect();
        $db->table('settings')->insert([
            'setting_key'   => 'otp_force_in_testing',
            'setting_value' => '1',
            'setting_group' => 'smtp_otp',
            'label'         => 'Force OTP in Test',
            'input_type'    => 'boolean',
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        marketplace_setting('', null, true);

        // 1. Submit Buyer Registration -> Must redirect to /register/verify-otp without creating user yet
        $sess = [csrf_token() => csrf_hash()];
        $reg  = $this->withSession($sess)->post('/register', $this->withCsrf([
            'name'             => 'Putri Duyung',
            'email'            => 'putri.otp@nextmarket.id',
            'phone'            => '081277665544',
            'password'         => 'Rahasia@123',
            'password_confirm' => 'Rahasia@123',
        ]));
        $reg->assertRedirectTo('/register/verify-otp');
        $this->dontSeeInDatabase('users', ['email' => 'putri.otp@nextmarket.id']);

        $otpRow = $db->table('email_otps')->where('email', 'putri.otp@nextmarket.id')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($otpRow);

        // Overwrite otp_hash with a known test 6-digit code '482915' to test wrong vs right OTP verification
        $db->table('email_otps')->where('id', (int) $otpRow['id'])->update([
            'otp_hash' => password_hash('482915', PASSWORD_DEFAULT),
        ]);

        $pendingSession = [
            csrf_token()  => csrf_hash(),
            'pending_otp' => [
                'otp_id'       => (int) $otpRow['id'],
                'email'        => 'putri.otp@nextmarket.id',
                'name'         => 'Putri Duyung',
                'purpose'      => 'register',
                'expires_at'   => $otpRow['expires_at'],
                'last_sent_at' => time(),
            ],
        ];

        // 2. Wrong OTP must be rejected and increment attempts
        $wrong = $this->withSession($pendingSession)->post('/register/verify-otp', $this->withCsrf([
            'otp_code' => '000000',
        ]));
        $wrong->assertRedirectTo('/register/verify-otp');
        $this->dontSeeInDatabase('users', ['email' => 'putri.otp@nextmarket.id']);

        // 3. Valid 6-digit OTP must verify email, create active user, and redirect to '/'
        $valid = $this->withSession($pendingSession)->post('/register/verify-otp', $this->withCsrf([
            'otp_code' => '482915',
        ]));
        $valid->assertRedirectTo('/');
        $this->seeInDatabase('users', ['email' => 'putri.otp@nextmarket.id', 'status' => 'active']);

        marketplace_setting('', null, true);
    }
}
