<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Request;
use App\Services\TopupService;
use Throwable;

class SepayWebhookController extends Controller
{
    public function handle(): void
    {
        $authHeader = Request::header('Authorization');
        if (!TopupService::verifySepayAuth($authHeader)) {
            Logger::warning('SePay webhook bị từ chối do sai hoặc thiếu Authorization Apikey', [
                'ip' => Request::ip(),
            ]);
            $this->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
            return;
        }

        $payload = Request::json();
        if (!is_array($payload) || empty($payload)) {
            $this->json([
                'success' => false,
                'message' => 'Invalid JSON payload',
            ], 400);
            return;
        }

        try {
            $result = TopupService::processWebhookPayload($payload);
            $this->json([
                'success' => $result['ok'],
                'action'  => $result['action'],
                'message' => $result['message'],
            ], 200);
        } catch (Throwable $e) {
            Logger::error('SePay webhook exception: ' . $e->getMessage(), [
                'ip' => Request::ip(),
            ]);
            $this->json([
                'success' => false,
                'message' => 'Internal server error',
            ], 500);
        }
    }
}
