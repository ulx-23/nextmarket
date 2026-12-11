<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ShippingService;

class ShippingApiController extends BaseController
{
    public function estimate()
    {
        $origin = strtoupper(trim((string) ($this->request->getGet('origin') ?: 'CGK')));
        $dest   = strtoupper(trim((string) ($this->request->getGet('dest') ?: 'CGK')));
        $weight = max(100, (int) ($this->request->getGet('weight') ?: 500));

        $rates = ShippingService::calculateRates($origin, $dest, $weight);

        return $this->response->setJSON([
            'status' => 'ok',
            'data'   => $rates,
        ]);
    }
}
