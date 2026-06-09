<?php

namespace App\Filters;

use App\Libraries\JwtService;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use RuntimeException;

class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $token = $this->extractBearerToken($request->getHeaderLine('Authorization'));

        if ($token === null) {
            return Services::response()->setStatusCode(401)->setJSON([
                'message' => 'Token not provided.',
            ]);
        }

        try {
            $payload = (new JwtService())->decodeToken($token);
        } catch (RuntimeException $exception) {
            return Services::response()->setStatusCode(401)->setJSON([
                'message' => 'Invalid or expired token.',
            ]);
        }

        $user = (new UserModel())
            ->where('id', $payload['sub'] ?? null)
            ->where('tenant_id', $payload['tenant_id'] ?? null)
            ->where('is_active', 1)
            ->first();

        if ($user === null) {
            return Services::response()->setStatusCode(401)->setJSON([
                'message' => 'User not found or inactive.',
            ]);
        }

        $tenant = (new TenantModel())
            ->where('id', $user['tenant_id'])
            ->where('is_active', 1)
            ->first();

        if ($tenant === null) {
            return Services::response()->setStatusCode(403)->setJSON([
                'message' => 'Tenant is inactive or not found.',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function extractBearerToken(string $authorizationHeader): ?string
    {
        if ($authorizationHeader === '') {
            return null;
        }

        if (! preg_match('/^Bearer\s+(.*)$/i', $authorizationHeader, $matches)) {
            return null;
        }

        return trim($matches[1]) !== '' ? trim($matches[1]) : null;
    }
}
