<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class ThrottleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (ENVIRONMENT === 'testing') {
            return null;
        }

        $throttler = Services::throttler();
        $limit     = isset($arguments[0]) ? (int) $arguments[0] : 30;
        $seconds   = isset($arguments[1]) ? (int) $arguments[1] : 60;
        $key       = 'nm_rate_' . md5($request->getIPAddress() . '_' . $request->getUri()->getPath());

        if ($throttler->check($key, $limit, $seconds) === false) {
            if ($request->isAJAX() || str_starts_with($request->getUri()->getPath(), 'api/')) {
                return Services::response()
                    ->setStatusCode(429)
                    ->setJSON(['status' => 'error', 'message' => 'Terlalu banyak permintaan. Silakan coba beberapa saat lagi.']);
            }

            return Services::response()
                ->setStatusCode(429)
                ->setBody('Terlalu banyak permintaan (Rate Limit Exceeded). Silakan tunggu 1 menit.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
