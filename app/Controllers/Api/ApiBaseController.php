<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\JwtService;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

abstract class ApiBaseController extends BaseController
{
    protected JwtService $jwt;
    protected UserModel $users;
    protected TenantModel $tenants;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->jwt = new JwtService();
        $this->users = new UserModel();
        $this->tenants = new TenantModel();
    }

    protected function readInput(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json) && $json !== []) {
            return $json;
        }

        $raw = $this->request->getRawInput();
        if (is_array($raw) && $raw !== []) {
            return $raw;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    protected function getBearerToken(): ?string
    {
        $authorization = $this->request->getHeaderLine('Authorization');

        if ($authorization === '') {
            return null;
        }

        if (! preg_match('/^Bearer\s+(.*)$/i', $authorization, $matches)) {
            return null;
        }

        $token = trim($matches[1]);
        return $token !== '' ? $token : null;
    }

    /**
     * @return array{payload: array<string, mixed>, user: array<string, mixed>, tenant: array<string, mixed>}|ResponseInterface
     */
    protected function resolveAuthContext(): array|ResponseInterface
    {
        $token = $this->getBearerToken();
        if ($token === null) {
            return $this->response->setStatusCode(401)->setJSON([
                'message' => 'Token not provided.',
            ]);
        }

        try {
            $payload = $this->jwt->decodeToken($token);
        } catch (RuntimeException $exception) {
            return $this->response->setStatusCode(401)->setJSON([
                'message' => 'Token is invalid or expired.',
            ]);
        }

        $user = $this->users
            ->where('id', $payload['sub'] ?? null)
            ->where('tenant_id', $payload['tenant_id'] ?? null)
            ->where('is_active', 1)
            ->first();

        if ($user === null) {
            return $this->response->setStatusCode(401)->setJSON([
                'message' => 'User not found.',
            ]);
        }

        $tenant = $this->tenants
            ->where('id', $user['tenant_id'])
            ->where('is_active', 1)
            ->first();

        if ($tenant === null) {
            return $this->response->setStatusCode(403)->setJSON([
                'message' => 'Tenant is inactive or not found.',
            ]);
        }

        return [
            'payload' => $payload,
            'user' => $user,
            'tenant' => $tenant,
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function paginationMeta(int $total, int $page, int $perPage): array
    {
        $lastPage = (int) max(1, (int) ceil($total / max(1, $perPage)));

        return [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
        ];
    }

    protected function toNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        return $trimmed === '' ? null : $trimmed;
    }

    protected function toBool(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return $default;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $filtered ?? $default;
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    protected function paginatedResponse(array $items, int $total, int $page, int $perPage): ResponseInterface
    {
        $meta = $this->paginationMeta($total, $page, $perPage);

        return $this->response->setJSON([
            'data' => $items,
            'current_page' => $meta['current_page'],
            'per_page' => $meta['per_page'],
            'total' => $meta['total'],
            'last_page' => $meta['last_page'],
        ]);
    }

    /**
     * @param array<string, mixed> $errors
     */
    protected function validationErrorResponse(array $errors): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON([
            'errors' => $errors,
        ]);
    }
}
