<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('is_logged_in') || ! $session->get('user_id')) {
            if ($request->isAJAX() || str_starts_with($request->getUri()->getPath(), 'api/')) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
            }

            $session->set('redirect_url', current_url());
            return redirect()->to('/login')->with('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        }

        // Verify account status is still active
        $db   = \Config\Database::connect();
        $user = $db->table('users')
            ->select('id, status, deleted_at')
            ->where('id', (int) $session->get('user_id'))
            ->get()
            ->getRowArray();

        if (! $user || $user['deleted_at'] !== null || $user['status'] !== 'active') {
            $session->destroy();
            return redirect()->to('/login')->with('error', 'Akun Anda sedang dinonaktifkan atau ditangguhkan.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
