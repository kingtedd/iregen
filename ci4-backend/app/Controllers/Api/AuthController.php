<?php

namespace App\Controllers\Api;

use App\Models\RoleModel;
use App\Models\UserProfileModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class AuthController extends ApiBaseController
{
    protected UserProfileModel $profiles;
    protected RoleModel $roles;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->profiles = new UserProfileModel();
        $this->roles = new RoleModel();
    }

    public function login()
    {
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email',
            'password' => 'required|min_length[6]',
            'tenant' => 'required',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $tenantValue = trim((string) $input['tenant']);

        $tenant = $this->tenants
            ->groupStart()
            ->where('slug', $tenantValue)
            ->orWhere('domain', $tenantValue)
            ->groupEnd()
            ->where('is_active', 1)
            ->first();

        if ($tenant === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found or inactive.',
            ]);
        }

        $user = $this->users
            ->where('email', (string) $input['email'])
            ->where('tenant_id', (string) $tenant['id'])
            ->where('is_active', 1)
            ->first();

        if ($user === null || ! password_verify((string) $input['password'], (string) $user['password'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'message' => 'Invalid credentials.',
            ]);
        }

        $profile = $this->profiles->where('user_id', (int) $user['id'])->first();
        $role = $this->resolveRole($profile);
        $token = $this->jwt->issueToken($user);

        return $this->response->setJSON([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->getTtlSeconds(),
            'user' => $this->buildUserPayload($user, $tenant, $profile, $role),
        ]);
    }

    public function me()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $user = $context['user'];
        $tenant = $context['tenant'];
        $profile = $this->profiles->where('user_id', (int) $user['id'])->first();
        $role = $this->resolveRole($profile);

        return $this->response->setJSON(
            $this->buildUserPayload($user, $tenant, $profile, $role)
        );
    }

    public function refresh()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $user = $context['user'];
        $newToken = $this->jwt->issueToken($user);

        return $this->response->setJSON([
            'access_token' => $newToken,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->getTtlSeconds(),
        ]);
    }

    public function logout()
    {
        return $this->response->setJSON([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function updateProfile()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'full_name' => 'permit_empty|max_length[255]',
            'phone' => 'permit_empty|max_length[20]',
            'department' => 'permit_empty|max_length[100]',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $userId = (int) $context['user']['id'];
        $profile = $this->profiles->where('user_id', $userId)->first();

        $payload = [
            'full_name' => $this->toNullableString($input['full_name'] ?? null),
            'phone' => $this->toNullableString($input['phone'] ?? null),
            'department' => $this->toNullableString($input['department'] ?? null),
        ];

        if ($profile === null) {
            $this->profiles->insert(array_merge([
                'id' => \App\Libraries\Uuid::v4(),
                'user_id' => $userId,
            ], $payload));
        } else {
            $this->profiles->update($profile['id'], $payload);
        }

        return $this->response->setJSON([
            'message' => 'Profile updated successfully.',
        ]);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $tenant
     * @param array<string, mixed>|null $profile
     * @param array<string, mixed>|null $role
     * @return array<string, mixed>
     */
    private function buildUserPayload(array $user, array $tenant, ?array $profile, ?array $role): array
    {
        return [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'tenant_id' => (string) $user['tenant_id'],
            'is_active' => (bool) $user['is_active'],
            'profile' => $profile,
            'tenant' => [
                'id' => (string) $tenant['id'],
                'name' => (string) $tenant['name'],
                'slug' => (string) $tenant['slug'],
            ],
            'role' => $role,
        ];
    }

    /**
     * @param array<string, mixed>|null $profile
     * @return array<string, mixed>|null
     */
    private function resolveRole(?array $profile): ?array
    {
        if (! is_array($profile)) {
            return null;
        }

        $roleId = $this->toNullableString($profile['role_id'] ?? null);
        if ($roleId === null) {
            return null;
        }

        $role = $this->roles->find($roleId);
        if (! is_array($role)) {
            return null;
        }

        return [
            'id' => (string) $role['id'],
            'name' => (string) $role['name'],
            'description' => $role['description'] ?? null,
            'is_system' => (bool) ($role['is_system'] ?? false),
        ];
    }
}
