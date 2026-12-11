<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->setAutoRoute(false);

// =========================================================================
// 1. PUBLIC STOREFRONT, SEO & CATALOG ROUTES
// =========================================================================
$routes->get('/', 'Home::index');
$routes->get('vouchers', 'Home::vouchers');
$routes->get('page/(:segment)', 'Home::page/$1');
$routes->get('sitemap.xml', 'Home::sitemap');
$routes->get('robots.txt', 'Home::robots');

$routes->get('products', 'ProductController::catalog');
$routes->get('stores', 'ProductController::stores');
$routes->get('category/(:segment)', 'ProductController::category/$1');
$routes->get('store/(:segment)', 'ProductController::store/$1');
$routes->get('product/(:segment)', 'ProductController::detail/$1');

// =========================================================================
// 2. PUBLIC & WEBHOOK API ROUTES
// =========================================================================
$routes->get('api/search/live', 'Api\SearchApiController::live', ['filter' => 'throttle:120,60']);
$routes->get('api/shipping/estimate', 'Api\ShippingApiController::estimate', ['filter' => 'throttle:120,60']);
$routes->post('api/webhook/midtrans', 'Api\MidtransWebhookController::notify');

// =========================================================================
// 3. AUTHENTICATION, EMAIL OTP & SELLER ONBOARDING ROUTES
// =========================================================================
$routes->get('login', 'Auth\AuthController::loginForm');
$routes->post('login', 'Auth\AuthController::login', ['filter' => 'throttle:20,60']);
$routes->get('register', 'Auth\AuthController::registerForm');
$routes->post('register', 'Auth\AuthController::register', ['filter' => 'throttle:15,60']);
$routes->get('register/verify-otp', 'Auth\AuthController::verifyOtpForm');
$routes->post('register/verify-otp', 'Auth\AuthController::verifyOtp', ['filter' => 'throttle:15,60']);
$routes->post('register/resend-otp', 'Auth\AuthController::resendOtp', ['filter' => 'throttle:6,60']);
$routes->get('register/cancel-otp', 'Auth\AuthController::cancelOtp');
$routes->get('register/seller', 'Auth\AuthController::registerSellerForm');
$routes->post('register/seller', 'Auth\AuthController::registerSeller', ['filter' => 'throttle:15,60']);
$routes->post('logout', 'Auth\AuthController::logout', ['filter' => 'auth']);

// =========================================================================
// 4. CART, CHECKOUT & CHAT ROUTES (AUTHENTICATED USERS)
// =========================================================================
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    // Multi-Seller Cart
    $routes->get('cart', 'CartController::index');
    $routes->post('cart/add', 'CartController::add');
    $routes->post('cart/update', 'CartController::update');
    $routes->post('cart/remove/(:num)', 'CartController::remove/$1');

    // Atomic Multi-Seller Checkout & Midtrans Payment
    $routes->get('checkout', 'CheckoutController::index');
    $routes->post('checkout/validate-voucher', 'CheckoutController::validateVoucher');
    $routes->post('checkout/place', 'CheckoutController::placeOrder');
    $routes->get('checkout/payment/(:segment)', 'CheckoutController::payment/$1');
    $routes->post('checkout/payment/(:segment)/simulate', 'CheckoutController::simulatePayment/$1');

    // Buyer-Seller Chat Messenger
    $routes->get('chat', 'ChatController::index');
    $routes->get('chat/(:num)', 'ChatController::index/$1');
    $routes->post('chat/start', 'ChatController::start');
    $routes->get('api/chat/(:num)/messages', 'ChatController::fetchMessages/$1');
    $routes->post('api/chat/(:num)/send', 'ChatController::sendMessage/$1');
});

// =========================================================================
// 5. BUYER PORTAL ROUTES
// =========================================================================
$routes->group('buyer', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'Buyer\BuyerPortalController::dashboard');
    $routes->get('profile', 'Buyer\BuyerPortalController::profile');
    $routes->post('profile', 'Buyer\BuyerPortalController::updateProfile');

    $routes->get('addresses', 'Buyer\BuyerPortalController::addresses');
    $routes->post('addresses/save', 'Buyer\BuyerPortalController::saveAddress');
    $routes->post('addresses/default/(:num)', 'Buyer\BuyerPortalController::setDefaultAddress/$1');
    $routes->post('addresses/delete/(:num)', 'Buyer\BuyerPortalController::deleteAddress/$1');

    $routes->get('orders', 'Buyer\BuyerPortalController::orders');
    $routes->get('orders/(:segment)', 'Buyer\BuyerPortalController::orderDetail/$1');
    $routes->post('orders/(:segment)/cancel', 'Buyer\BuyerPortalController::cancelUnpaidOrder/$1');
    $routes->post('sub-orders/(:num)/complete', 'Buyer\BuyerPortalController::completeSubOrder/$1');

    $routes->post('reviews/submit', 'Buyer\BuyerPortalController::submitReview');
    $routes->get('reviews', 'Buyer\BuyerPortalController::reviews');

    $routes->post('disputes/submit', 'Buyer\BuyerPortalController::submitDispute');
    $routes->get('refunds', 'Buyer\BuyerPortalController::refunds');

    $routes->get('wishlist', 'Buyer\BuyerPortalController::wishlist');
    $routes->post('wishlist/toggle', 'Buyer\BuyerPortalController::toggleWishlist');

    $routes->get('vouchers', 'Buyer\BuyerPortalController::vouchers');
    $routes->get('notifications', 'Buyer\BuyerPortalController::notifications');
    $routes->post('notifications/read-all', 'Buyer\BuyerPortalController::markAllNotificationsRead');
});

// =========================================================================
// 6. SELLER CENTER ROUTES (STRICT RBAC: role:seller)
// =========================================================================
$routes->group('seller', ['filter' => ['auth', 'role:seller']], static function ($routes) {
    $routes->get('dashboard', 'Seller\DashboardController::index');

    $routes->get('products', 'Seller\ProductManageController::index');
    $routes->get('products/create', 'Seller\ProductManageController::create');
    $routes->post('products/store', 'Seller\ProductManageController::store');
    $routes->get('products/edit/(:num)', 'Seller\ProductManageController::edit/$1');
    $routes->post('products/update/(:num)', 'Seller\ProductManageController::update/$1');
    $routes->post('products/delete/(:num)', 'Seller\ProductManageController::delete/$1');

    $routes->get('orders', 'Seller\OrderManageController::index');
    $routes->get('orders/(:segment)', 'Seller\OrderManageController::detail/$1');
    $routes->post('orders/(:segment)/confirm', 'Seller\OrderManageController::confirm/$1');
    $routes->post('orders/(:segment)/ship', 'Seller\OrderManageController::ship/$1');
    $routes->post('orders/(:segment)/deliver', 'Seller\OrderManageController::simulateDelivery/$1');

    $routes->get('vouchers', 'Seller\PortalController::vouchers');
    $routes->post('vouchers/save', 'Seller\PortalController::saveVoucher');
    $routes->post('vouchers/toggle/(:num)', 'Seller\PortalController::toggleVoucher/$1');

    $routes->get('reviews', 'Seller\PortalController::reviews');
    $routes->post('reviews/reply/(:num)', 'Seller\PortalController::replyReview/$1');

    $routes->get('finance', 'Seller\PortalController::finance');
    $routes->post('finance/bank', 'Seller\PortalController::updateBank');
    $routes->post('finance/withdraw', 'Seller\PortalController::requestWithdrawal');

    $routes->get('settings', 'Seller\PortalController::settings');
    $routes->post('settings', 'Seller\PortalController::updateSettings');
});

// =========================================================================
// 7. ADMIN CONTROL CENTER ROUTES (STRICT RBAC: role:admin)
// =========================================================================
$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function ($routes) {
    $routes->get('dashboard', 'Admin\DashboardController::index');

    $routes->get('users', 'Admin\UserSellerController::users');
    $routes->post('users/status/(:num)', 'Admin\UserSellerController::updateUserStatus/$1');
    $routes->get('sellers', 'Admin\UserSellerController::sellers');
    $routes->post('sellers/verify/(:num)', 'Admin\UserSellerController::verifySeller/$1');

    $routes->get('categories', 'Admin\CatalogCampaignController::categories');
    $routes->post('categories/save', 'Admin\CatalogCampaignController::saveCategory');
    $routes->post('categories/toggle/(:num)', 'Admin\CatalogCampaignController::toggleCategory/$1');

    $routes->get('products', 'Admin\CatalogCampaignController::products');
    $routes->post('products/moderate/(:num)', 'Admin\CatalogCampaignController::moderateProduct/$1');

    $routes->get('vouchers', 'Admin\CatalogCampaignController::vouchers');
    $routes->post('vouchers/save', 'Admin\CatalogCampaignController::saveVoucher');
    $routes->post('vouchers/toggle/(:num)', 'Admin\CatalogCampaignController::toggleVoucher/$1');
    $routes->post('flash-sales/add-product', 'Admin\CatalogCampaignController::addFlashSaleProduct');

    $routes->get('banners', 'Admin\CatalogCampaignController::banners');
    $routes->post('banners/save', 'Admin\CatalogCampaignController::saveBanner');
    $routes->post('banners/toggle/(:num)', 'Admin\CatalogCampaignController::toggleBanner/$1');
    $routes->post('banners/delete/(:num)', 'Admin\CatalogCampaignController::deleteBanner/$1');

    $routes->get('orders', 'Admin\TransactionFinanceController::orders');
    $routes->get('finance', 'Admin\TransactionFinanceController::finance');
    $routes->post('finance/withdrawals/(:num)', 'Admin\TransactionFinanceController::processWithdrawal/$1');

    $routes->get('disputes', 'Admin\TransactionFinanceController::disputes');
    $routes->post('disputes/refunds/(:num)', 'Admin\TransactionFinanceController::resolveRefund/$1');
    $routes->post('disputes/complaints/(:num)', 'Admin\TransactionFinanceController::resolveComplaint/$1');

    $routes->get('reviews', 'Admin\TransactionFinanceController::reviews');
    $routes->post('reviews/moderate/(:num)', 'Admin\TransactionFinanceController::moderateReview/$1');

    $routes->get('reports', 'Admin\TransactionFinanceController::reports');
    $routes->get('reports/export/excel', 'Admin\TransactionFinanceController::exportExcel');
    $routes->get('reports/export/pdf', 'Admin\TransactionFinanceController::exportPdf');

    $routes->get('settings', 'Admin\TransactionFinanceController::settings');
    $routes->post('settings', 'Admin\TransactionFinanceController::saveSettings');
    $routes->post('settings/test-smtp', 'Admin\TransactionFinanceController::testSmtp');

    $routes->get('audit-logs', 'Admin\TransactionFinanceController::auditLogs');
});
