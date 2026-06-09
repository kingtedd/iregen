<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\RoleModel;
use App\Models\UserProfileModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class UserController extends ApiBaseController
{
    protected UserProfileModel $profiles;
    protected RoleModel $roles;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->profiles = new UserProfileModel();
        $this->roles = new RoleModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 15)));
        $offset = ($page - 1) * $perPage;
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $db = db_connect();
        $baseBuilder = $db->table('users u')
            ->select('u.id, u.tenant_id, u.name, u.email, u.is_active, u.created_at, up.full_name, up.phone, up.department, up.role_id, r.name AS role_name')
            ->join('user_profiles up', 'up.user_id = u.id AND up.deleted_at IS NULL', 'left')
            ->join('roles r', 'r.id = up.role_id AND r.deleted_at IS NULL', 'left')
            ->where('u.tenant_id', $tenantId)
            ->where('u.deleted_at', null);

        if ($search !== '') {
            $baseBuilder
                ->groupStart()
                ->like('u.email', $search)
                ->orLike('u.name', $search)
                ->orLike('up.full_name', $search)
                ->groupEnd();
        }

        $countBuilder = clone $baseBuilder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $baseBuilder
            ->orderBy('u.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(fn (array $row): array => $this->buildUserPayload($row), $rows);

        return $this->response->setJSON([
            'data' => $items,
            'meta' => $this->paginationMeta($total, $page, $perPage),
        ]);
    }

    public function store()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'required|max_length[255]',
            'email' => 'required|valid_email|max_length[255]',
            'password' => 'required|min_length[8]',
            'password_confirmation' => 'required|matches[password]',
            'full_name' => 'permit_empty|max_length[255]',
            'phone' => 'permit_empty|max_length[20]',
            'department' => 'permit_empty|max_length[100]',
            'role_id' => 'permit_empty|max_length[36]',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        if ($this->users->where('tenant_id', $tenantId)->where('email', (string) $input['email'])->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Email already exists for this tenant.',
            ]);
        }

        $roleId = $this->toNullableString($input['role_id'] ?? null);
        if ($roleId !== null && ! $this->roleExists($roleId, $tenantId)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'role_id' => ['The selected role is invalid.'],
                ],
            ]);
        }

        $db = db_connect();
        $db->transStart();

        $userId = (int) $this->users->insert([
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'email' => (string) $input['email'],
            'password' => password_hash((string) $input['password'], PASSWORD_BCRYPT),
            'is_active' => 1,
        ], true);

        $this->profiles->insert([
            'id' => Uuid::v4(),
            'user_id' => $userId,
            'full_name' => $this->toNullableString($input['full_name'] ?? null),
            'phone' => $this->toNullableString($input['phone'] ?? null),
            'department' => $this->toNullableString($input['department'] ?? null),
            'role_id' => $roleId,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Failed to create user.',
            ]);
        }

        $user = $this->findUserById($userId, $tenantId);

        return $this->response->setStatusCode(201)->setJSON($user);
    }

    public function show(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $user = $this->findUserById($id, $tenantId);

        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'User not found.',
            ]);
        }

        return $this->response->setJSON($user);
    }

    public function update(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $existing = $this->users->where('tenant_id', $tenantId)->where('id', $id)->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'User not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'email' => 'permit_empty|valid_email|max_length[255]',
            'password' => 'permit_empty|min_length[8]',
            'password_confirmation' => 'permit_empty|matches[password]',
            'is_active' => 'permit_empty',
            'full_name' => 'permit_empty|max_length[255]',
            'phone' => 'permit_empty|max_length[20]',
            'department' => 'permit_empty|max_length[100]',
            'role_id' => 'permit_empty|max_length[36]',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        if (array_key_exists('email', $input)) {
            $newEmail = (string) $input['email'];
            if ($newEmail !== '' && $newEmail !== (string) $existing['email']) {
                if ($this->users->where('tenant_id', $tenantId)->where('email', $newEmail)->first() !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Email already exists for this tenant.',
                    ]);
                }
            }
        }

        $roleId = null;
        $hasRoleUpdate = array_key_exists('role_id', $input);
        if ($hasRoleUpdate) {
            $roleId = $this->toNullableString($input['role_id']);
            if ($roleId !== null && ! $this->roleExists($roleId, $tenantId)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        'role_id' => ['The selected role is invalid.'],
                    ],
                ]);
            }
        }

        $userUpdate = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $userUpdate['name'] = (string) $input['name'];
        }

        if (array_key_exists('email', $input) && trim((string) $input['email']) !== '') {
            $userUpdate['email'] = (string) $input['email'];
        }

        if (array_key_exists('is_active', $input)) {
            $userUpdate['is_active'] = $this->toBool($input['is_active'], (bool) $existing['is_active']) ? 1 : 0;
        }

        if (array_key_exists('password', $input) && trim((string) $input['password']) !== '') {
            $userUpdate['password'] = password_hash((string) $input['password'], PASSWORD_BCRYPT);
        }

        if ($userUpdate !== []) {
            $this->users->update($id, $userUpdate);
        }

        $profileUpdate = [];
        foreach (['full_name', 'phone', 'department'] as $field) {
            if (array_key_exists($field, $input)) {
                $profileUpdate[$field] = $this->toNullableString($input[$field]);
            }
        }

        if ($hasRoleUpdate) {
            $profileUpdate['role_id'] = $roleId;
        }

        if ($profileUpdate !== []) {
            $profile = $this->profiles->where('user_id', $id)->first();

            if ($profile === null) {
                $this->profiles->insert(array_merge([
                    'id' => Uuid::v4(),
                    'user_id' => $id,
                ], $profileUpdate));
            } else {
                $this->profiles->update($profile['id'], $profileUpdate);
            }
        }

        $user = $this->findUserById($id, $tenantId);

        return $this->response->setJSON($user);
    }

    public function destroy(int $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $authUserId = (int) $context['user']['id'];

        if ($authUserId === $id) {
            return $this->response->setStatusCode(403)->setJSON([
                'message' => 'Cannot delete your own account.',
            ]);
        }

        $user = $this->users->where('tenant_id', $tenantId)->where('id', $id)->first();
        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'User not found.',
            ]);
        }

        $this->users->delete($id);

        return $this->response->setJSON([
            'message' => 'User deleted successfully.',
        ]);
    }

    private function roleExists(string $roleId, string $tenantId): bool
    {
        return $this->roles
            ->where('id', $roleId)
            ->where('tenant_id', $tenantId)
            ->first() !== null;
    }

    private function findUserById(int $userId, string $tenantId): ?array
    {
        $db = db_connect();

        $row = $db->table('users u')
            ->select('u.id, u.tenant_id, u.name, u.email, u.is_active, u.created_at, up.full_name, up.phone, up.department, up.role_id, r.name AS role_name')
            ->join('user_profiles up', 'up.user_id = u.id AND up.deleted_at IS NULL', 'left')
            ->join('roles r', 'r.id = up.role_id AND r.deleted_at IS NULL', 'left')
            ->where('u.id', $userId)
            ->where('u.tenant_id', $tenantId)
            ->where('u.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return null;
        }

        return $this->buildUserPayload($row);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function buildUserPayload(array $row): array
    {
        $roleId = $this->toNullableString($row['role_id'] ?? null);
        $roleName = $this->toNullableString($row['role_name'] ?? null);

        return [
            'id' => (int) $row['id'],
            'tenant_id' => (string) $row['tenant_id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'is_active' => (bool) $row['is_active'],
            'created_at' => $row['created_at'],
            'role_id' => $roleId,
            'profile' => [
                'full_name' => $this->toNullableString($row['full_name'] ?? null),
                'phone' => $this->toNullableString($row['phone'] ?? null),
                'department' => $this->toNullableString($row['department'] ?? null),
                'role_id' => $roleId,
            ],
            'role' => $roleId === null || $roleName === null ? null : [
                'id' => $roleId,
                'name' => $roleName,
            ],
        ];
    }
}
