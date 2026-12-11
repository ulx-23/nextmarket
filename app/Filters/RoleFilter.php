<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('is_logged_in')) {
            return redirect()->to('/login')->with('warning', 'Silakan login terlebih dahulu.');
        }

        $userRole = (string) $session->get('user_role');
        $allowed  = is_array($arguments) ? $arguments : [$arguments];

        if (! empty($allowed) && ! in_array($userRole, $allowed, true)) {
            if ($request->isAJAX() || str_starts_with($request->getUri()->getPath(), 'api/')) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['status' => 'error', 'message' => 'Akses ditolak untuk role Anda.']);
            }

            return redirect()->to('/')->with('error', 'Anda tidak memiliki izin untuk mengakses halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
