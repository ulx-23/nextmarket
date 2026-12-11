<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\MidtransService;
use RuntimeException;

class MidtransWebhookController extends BaseController
{
    public function notify()
    {
        $payload = $this->request->getJSON(true);
        if (empty($payload) || ! is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $orderId      = (string) ($payload['order_id'] ?? '');
        $statusCode   = (string) ($payload['status_code'] ?? '');
        $grossAmount  = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $signatureKey === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Missing required webhook fields.',
            ]);
        }

        $isValid = MidtransService::verifyWebhookSignature($orderId, $statusCode, $grossAmount, $signatureKey);

        try {
            $result = MidtransService::processPaymentNotification($payload, $isValid, $this->request->getIPAddress());
            return $this->response->setStatusCode(200)->setJSON([
                'status' => 'ok',
                'data'   => $result,
            ]);
        } catch (RuntimeException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'signature') ? 403 : 404;
            return $this->response->setStatusCode($code)->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }
}
