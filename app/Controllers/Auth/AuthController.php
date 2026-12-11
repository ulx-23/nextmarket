<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Libraries\AuditService;
use App\Libraries\FinancialLedgerService;
use App\Libraries\NotificationService;
use App\Libraries\OtpMailService;
use App\Libraries\ShippingService;
use App\Libraries\UploadService;
use App\Models\StoreModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (is_logged_in()) {
            return $this->redirectByRole((string) session()->get('user_role'));
        }
        return view('auth/login', ['title' => 'Masuk ke Akun']);
    }

    public function login()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $password  = (string) $this->request->getPost('password');
        $userModel = new UserModel();
        $user      = $userModel->findWithRoleByEmail($email);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            AuditService::log('login_failed', 'users', null, 'Percobaan login gagal untuk email: ' . $email);
            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi tidak sesuai.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang ditangguhkan atau dinonaktifkan.');
        }

        $userModel->update((int) $user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        $session = session();
        $session->regenerate();
        $this->setUserSession($user);

        AuditService::log('login_success', 'users', (int) $user['id'], 'Pengguna berhasil login.', null, null, (int) $user['id'], $user['role_slug']);

        $intended = $session->get('redirect_url');
        if ($intended) {
            $session->remove('redirect_url');
            return redirect()->to($intended)->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        }

        return $this->redirectByRole($user['role_slug']);
    }

    public function registerForm()
    {
        if (is_logged_in()) {
            return redirect()->to('/');
        }
        return view('auth/register', [
            'title'      => 'Daftar Akun Pembeli',
            'otpEnabled' => OtpMailService::isOtpRegistrationEnabled(),
        ]);
    }

    public function register()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'phone'            => 'required|min_length[9]|max_length[25]',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'name'          => trim((string) $this->request->getPost('name')),
            'email'         => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'         => trim((string) $this->request->getPost('phone')),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ];

        if (OtpMailService::isOtpRegistrationEnabled()) {
            $otpRes = OtpMailService::createAndSendOtp(
                $payload['email'],
                $payload['name'],
                'register',
                $payload,
                $this->request->getIPAddress()
            );

            if (! $otpRes['ok']) {
                return redirect()->back()->withInput()->with('error', $otpRes['error'] ?? 'Gagal mengirim kode OTP.');
            }

            session()->set('pending_otp', [
                'otp_id'       => (int) $otpRes['otp_id'],
                'email'        => $payload['email'],
                'name'         => $payload['name'],
                'purpose'      => 'register',
                'expires_at'   => $otpRes['expires_at'],
                'last_sent_at' => time(),
                'simulated'    => (bool) ($otpRes['simulated'] ?? false),
                'debug_code'   => $otpRes['debug_code'] ?? null,
            ]);

            AuditService::log('register_otp_sent', 'email_otps', (int) $otpRes['otp_id'], 'Kode OTP pendaftaran dikirim ke ' . $payload['email']);

            return redirect()->to('/register/verify-otp')
                ->with('success', 'Kode verifikasi OTP 6 digit telah dikirim ke ' . OtpMailService::maskEmail($payload['email']) . '.');
        }

        return $this->completeBuyerAccountCreation($payload);
    }

    public function registerSellerForm()
    {
        $user = current_user();
        if ($user && $user['role'] === 'seller' && ! empty($user['store_id'])) {
            return redirect()->to('/seller/dashboard');
        }

        return view('auth/register_seller', [
            'title'      => 'Buka Toko Seller di NEXTMARKET',
            'cities'     => ShippingService::getSupportedCities(),
            'user'       => $user,
            'otpEnabled' => empty($user) && OtpMailService::isOtpRegistrationEnabled(),
        ]);
    }

    public function registerSeller()
    {
        $loggedUser = current_user();
        $rules      = [
            'store_name'          => 'required|min_length[3]|max_length[140]',
            'city_code'           => 'required',
            'full_address'        => 'required|min_length[10]',
            'document_number'     => 'required|min_length[8]|max_length[50]',
            'bank_name'           => 'required|max_length[60]',
            'bank_account_number' => 'required|min_length[6]|max_length[40]',
            'bank_account_holder' => 'required|min_length[3]|max_length[120]',
        ];

        if (! $loggedUser) {
            $rules['name']             = 'required|min_length[3]|max_length[120]';
            $rules['email']            = 'required|valid_email|is_unique[users.email]';
            $rules['phone']            = 'required|min_length[9]|max_length[25]';
            $rules['password']         = 'required|min_length[8]';
            $rules['password_confirm'] = 'required|matches[password]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Optional logo, banner & document upload
        $logoPath = null;
        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->isValid() && ! $logoFile->hasMoved()) {
            $up = UploadService::uploadImage($logoFile, 'stores');
            if (! $up['ok']) {
                return redirect()->back()->withInput()->with('error', 'Logo Toko: ' . $up['error']);
            }
            $logoPath = $up['path'];
        }

        $bannerPath = null;
        $bannerFile = $this->request->getFile('banner');
        if ($bannerFile && $bannerFile->isValid() && ! $bannerFile->hasMoved()) {
            $up = UploadService::uploadImage($bannerFile, 'stores', 4096);
            if (! $up['ok']) {
                return redirect()->back()->withInput()->with('error', 'Banner Toko: ' . $up['error']);
            }
            $bannerPath = $up['path'];
        }

        $docPath = null;
        $docFile = $this->request->getFile('document_file');
        if ($docFile && $docFile->isValid() && ! $docFile->hasMoved()) {
            $up = UploadService::uploadDocument($docFile);
            if (! $up['ok']) {
                return redirect()->back()->withInput()->with('error', 'Dokumen Verifikasi: ' . $up['error']);
            }
            $docPath = $up['path'];
        }

        $payload = [
            'name'                => $loggedUser['name'] ?? trim((string) $this->request->getPost('name')),
            'email'               => $loggedUser['email'] ?? strtolower(trim((string) $this->request->getPost('email'))),
            'phone'               => trim((string) $this->request->getPost('phone')),
            'password_hash'       => $loggedUser ? '' : password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'store_name'          => trim((string) $this->request->getPost('store_name')),
            'tagline'             => trim((string) $this->request->getPost('tagline')),
            'description'         => trim((string) $this->request->getPost('description')),
            'logo_path'           => $logoPath,
            'banner_path'         => $bannerPath,
            'doc_path'            => $docPath,
            'city_code'           => (string) $this->request->getPost('city_code'),
            'postal_code'         => trim((string) $this->request->getPost('postal_code')),
            'full_address'        => trim((string) $this->request->getPost('full_address')),
            'document_number'     => trim((string) $this->request->getPost('document_number')),
            'bank_name'           => strtoupper(trim((string) $this->request->getPost('bank_name'))),
            'bank_account_number' => trim((string) $this->request->getPost('bank_account_number')),
            'bank_account_holder' => trim((string) $this->request->getPost('bank_account_holder')),
        ];

        if (! $loggedUser && OtpMailService::isOtpRegistrationEnabled()) {
            $otpRes = OtpMailService::createAndSendOtp(
                $payload['email'],
                $payload['name'],
                'register_seller',
                $payload,
                $this->request->getIPAddress()
            );

            if (! $otpRes['ok']) {
                return redirect()->back()->withInput()->with('error', $otpRes['error'] ?? 'Gagal mengirim kode OTP.');
            }

            session()->set('pending_otp', [
                'otp_id'       => (int) $otpRes['otp_id'],
                'email'        => $payload['email'],
                'name'         => $payload['name'],
                'purpose'      => 'register_seller',
                'expires_at'   => $otpRes['expires_at'],
                'last_sent_at' => time(),
                'simulated'    => (bool) ($otpRes['simulated'] ?? false),
                'debug_code'   => $otpRes['debug_code'] ?? null,
            ]);

            AuditService::log('register_seller_otp_sent', 'email_otps', (int) $otpRes['otp_id'], 'Kode OTP pembukaan toko dikirim ke ' . $payload['email']);

            return redirect()->to('/register/verify-otp')
                ->with('success', 'Kode verifikasi OTP 6 digit telah dikirim ke ' . OtpMailService::maskEmail($payload['email']) . '.');
        }

        return $this->completeSellerStoreCreation($payload, $loggedUser);
    }

    public function verifyOtpForm()
    {
        if (is_logged_in()) {
            return redirect()->to('/');
        }

        $pending = session()->get('pending_otp');
        if (empty($pending) || ! is_array($pending)) {
            return redirect()->to('/register')->with('warning', 'Silakan lengkapi formulir pendaftaran terlebih dahulu.');
        }

        $remainingSeconds = max(0, strtotime((string) $pending['expires_at']) - time());
        $resendCooldown   = max(0, 45 - (time() - (int) ($pending['last_sent_at'] ?? 0)));

        return view('auth/verify_otp', [
            'title'            => 'Verifikasi Kode OTP Email',
            'pending'          => $pending,
            'maskedEmail'      => OtpMailService::maskEmail((string) $pending['email']),
            'remainingSeconds' => $remainingSeconds,
            'resendCooldown'   => $resendCooldown,
        ]);
    }

    public function verifyOtp()
    {
        $pending = session()->get('pending_otp');
        if (empty($pending) || ! is_array($pending)) {
            return redirect()->to('/register')->with('warning', 'Sesi verifikasi OTP berakhir. Silakan daftar ulang.');
        }

        $code = trim((string) $this->request->getPost('otp_code'));
        if ($code === '') {
            $digits = (array) $this->request->getPost('otp_digits');
            $code   = implode('', $digits);
        }

        $check = OtpMailService::verifyOtp((int) $pending['otp_id'], (string) $pending['email'], $code);
        if (! $check['ok']) {
            return redirect()->to('/register/verify-otp')->with('error', $check['error'] ?? 'Kode OTP tidak valid.');
        }

        $payload = $check['payload'] ?? [];
        $exists  = (new UserModel())->where('email', (string) $pending['email'])->countAllResults() > 0;
        if ($exists) {
            session()->remove('pending_otp');
            return redirect()->to('/login')->with('warning', 'Email tersebut sudah terdaftar. Silakan masuk.');
        }

        session()->remove('pending_otp');

        if (($pending['purpose'] ?? 'register') === 'register_seller') {
            return $this->completeSellerStoreCreation($payload, null, true);
        }

        return $this->completeBuyerAccountCreation($payload, true);
    }

    public function resendOtp()
    {
        $pending = session()->get('pending_otp');
        if (empty($pending) || ! is_array($pending)) {
            return redirect()->to('/register');
        }

        $elapsed = time() - (int) ($pending['last_sent_at'] ?? 0);
        if ($elapsed < 45) {
            return redirect()->to('/register/verify-otp')
                ->with('warning', 'Mohon tunggu ' . (45 - $elapsed) . ' detik sebelum meminta pengiriman ulang OTP.');
        }

        $db  = \Config\Database::connect();
        $row = $db->table('email_otps')->where('id', (int) $pending['otp_id'])->get()->getRowArray();
        $payload = $row ? (json_decode((string) $row['payload_json'], true) ?: []) : [];

        if (empty($payload)) {
            session()->remove('pending_otp');
            return redirect()->to('/register')->with('warning', 'Sesi pendaftaran berakhir. Silakan isi ulang formulir.');
        }

        $otpRes = OtpMailService::createAndSendOtp(
            (string) $pending['email'],
            (string) $pending['name'],
            (string) ($pending['purpose'] ?? 'register'),
            $payload,
            $this->request->getIPAddress()
        );

        if (! $otpRes['ok']) {
            return redirect()->to('/register/verify-otp')->with('error', $otpRes['error'] ?? 'Gagal mengirim ulang OTP.');
        }

        session()->set('pending_otp', [
            'otp_id'       => (int) $otpRes['otp_id'],
            'email'        => $pending['email'],
            'name'         => $pending['name'],
            'purpose'      => $pending['purpose'] ?? 'register',
            'expires_at'   => $otpRes['expires_at'],
            'last_sent_at' => time(),
            'simulated'    => (bool) ($otpRes['simulated'] ?? false),
            'debug_code'   => $otpRes['debug_code'] ?? null,
        ]);

        return redirect()->to('/register/verify-otp')
            ->with('success', 'Kode OTP baru telah dikirim ulang ke ' . OtpMailService::maskEmail((string) $pending['email']) . '.');
    }

    public function cancelOtp()
    {
        $pending = session()->get('pending_otp');
        $purpose = is_array($pending) ? ($pending['purpose'] ?? 'register') : 'register';
        session()->remove('pending_otp');

        return redirect()->to($purpose === 'register_seller' ? '/register/seller' : '/register');
    }

    public function logout()
    {
        $uid  = session()->get('user_id') ? (int) session()->get('user_id') : null;
        $role = session()->get('user_role') ? (string) session()->get('user_role') : null;

        if ($uid) {
            AuditService::log('logout', 'users', $uid, 'Pengguna keluar dari sesi.', null, null, $uid, $role);
        }

        session()->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari akun.');
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function completeBuyerAccountCreation(array $payload, bool $viaOtp = false)
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $buyerRole = $db->table('roles')->where('slug', 'buyer')->get()->getRowArray();
        $roleId    = (int) ($buyerRole['id'] ?? 3);

        $userModel = new UserModel();
        $userId    = (int) $userModel->insert([
            'role_id'           => $roleId,
            'name'              => $payload['name'],
            'email'             => $payload['email'],
            'phone'             => $payload['phone'],
            'password_hash'     => $payload['password_hash'],
            'status'            => 'active',
            'email_verified_at' => $now,
            'last_login_at'     => $now,
        ], true);

        $db->table('carts')->insert(['user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
        $db->table('wishlists')->insert(['user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);

        NotificationService::notify(
            $userId,
            'welcome',
            'Selamat Datang di NEXTMARKET!',
            'Akun Anda telah aktif dan terverifikasi. Gunakan kode voucher NEXTHEMAT10 atau NEXTONGKIR untuk belanja pertama Anda!',
            '/buyer/vouchers'
        );

        AuditService::log(
            'register_buyer',
            'users',
            $userId,
            'Registrasi akun pembeli baru' . ($viaOtp ? ' (Terverifikasi OTP Email).' : '.'),
            null,
            null,
            $userId,
            'buyer'
        );

        $user = $userModel->findWithRoleById($userId);
        session()->regenerate();
        $this->setUserSession($user);

        return redirect()->to('/')->with(
            'success',
            $viaOtp
                ? 'Verifikasi OTP berhasil! Akun Anda telah aktif, selamat berbelanja di NEXTMARKET.'
                : 'Registrasi berhasil! Selamat berbelanja di NEXTMARKET.'
        );
    }

    /**
     * @param array<string, mixed>      $payload
     * @param array<string, mixed>|null $loggedUser
     */
    private function completeSellerStoreCreation(array $payload, ?array $loggedUser, bool $viaOtp = false)
    {
        $db           = \Config\Database::connect();
        $now          = date('Y-m-d H:i:s');
        $sellerRole   = $db->table('roles')->where('slug', 'seller')->get()->getRowArray();
        $sellerRoleId = (int) ($sellerRole['id'] ?? 2);

        $cities   = ShippingService::getSupportedCities();
        $cityCode = (string) ($payload['city_code'] ?? 'CGK');
        $cityMeta = $cities[$cityCode] ?? $cities['CGK'];

        $db->transException(true)->transStart();

        $userModel = new UserModel();
        if ($loggedUser) {
            $userId = (int) $loggedUser['id'];
            if ($loggedUser['role'] !== 'admin') {
                $userModel->update($userId, ['role_id' => $sellerRoleId]);
            }
        } else {
            $userId = (int) $userModel->insert([
                'role_id'           => $sellerRoleId,
                'name'              => $payload['name'],
                'email'             => $payload['email'],
                'phone'             => $payload['phone'],
                'password_hash'     => $payload['password_hash'],
                'status'            => 'active',
                'email_verified_at' => $now,
                'last_login_at'     => $now,
            ], true);
        }

        $storeName = (string) $payload['store_name'];
        $baseSlug  = url_title($storeName, '-', true) ?: 'store';
        $slug      = $baseSlug . '-' . substr(md5((string) $userId . microtime()), 0, 5);

        $storeModel = new StoreModel();
        $storeId    = (int) $storeModel->insert([
            'user_id'             => $userId,
            'store_name'          => $storeName,
            'slug'                => $slug,
            'tagline'             => $payload['tagline'] ?? '',
            'description'         => $payload['description'] ?? '',
            'logo'                => $payload['logo_path'] ?? null,
            'banner'              => $payload['banner_path'] ?? null,
            'phone'               => $payload['phone'] ?? '',
            'email'               => $payload['email'],
            'province'            => $cityMeta['province'],
            'city'                => $cityMeta['city'],
            'city_code'           => $cityCode,
            'postal_code'         => $payload['postal_code'] ?? '',
            'full_address'        => $payload['full_address'],
            'verification_status' => 'pending',
            'is_open'             => 1,
        ], true);

        $bankName   = (string) $payload['bank_name'];
        $bankNumber = (string) $payload['bank_account_number'];
        $bankHolder = (string) $payload['bank_account_holder'];

        $db->table('store_documents')->insert([
            'store_id'            => $storeId,
            'document_type'       => 'ktp_npwp',
            'document_number'     => $payload['document_number'],
            'file_path'           => $payload['doc_path'] ?? null,
            'account_bank_name'   => $bankName,
            'account_number'      => $bankNumber,
            'account_holder_name' => $bankHolder,
            'status'              => 'pending',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        FinancialLedgerService::ensureSellerBalance($storeId);
        $db->table('seller_balances')->where('store_id', $storeId)->update([
            'bank_name'           => $bankName,
            'bank_account_number' => $bankNumber,
            'bank_account_holder' => $bankHolder,
            'updated_at'          => $now,
        ]);

        $db->transComplete();

        AuditService::log(
            'register_seller_store',
            'seller_stores',
            $storeId,
            'Pengajuan pembukaan toko baru: ' . $storeName . ($viaOtp ? ' (Terverifikasi OTP Email)' : ''),
            null,
            null,
            $userId,
            'seller'
        );

        $admins = $db->table('users')->where('role_id', 1)->get()->getResultArray();
        foreach ($admins as $adm) {
            NotificationService::notify(
                (int) $adm['id'],
                'seller_application',
                'Pengajuan Seller Baru: ' . $storeName,
                'Toko "' . $storeName . '" menunggu verifikasi dokumen seller.',
                '/admin/sellers'
            );
        }

        $freshUser = $userModel->findWithRoleById($userId);
        session()->regenerate();
        $this->setUserSession($freshUser);

        return redirect()->to('/seller/dashboard')->with(
            'success',
            $viaOtp
                ? 'Verifikasi OTP berhasil! Pengajuan pembukaan toko telah dikirim ke tim Admin.'
                : 'Pengajuan pembukaan toko berhasil dikirim! Tim Admin akan memverifikasi toko Anda.'
        );
    }

    private function setUserSession(array $user): void
    {
        session()->set([
            'is_logged_in'       => true,
            'user_id'            => (int) $user['id'],
            'user_name'          => $user['name'],
            'user_email'         => $user['email'],
            'user_role'          => $user['role_slug'],
            'user_avatar'        => $user['avatar'],
            'store_id'           => $user['store_id'] ?? null,
            'store_name'         => $user['store_name'] ?? null,
            'store_verification' => $user['store_verification'] ?? null,
        ]);
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin'  => redirect()->to('/admin/dashboard'),
            'seller' => redirect()->to('/seller/dashboard'),
            default  => redirect()->to('/'),
        };
    }
}
