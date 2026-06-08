<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\PermissionModel;
use App\Models\RoleModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class RoleController extends ApiBaseController
{
    protected RoleModel $roles;
    protected PermissionModel $permissions;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->roles = new RoleModel();
        $this->permissions = new PermissionModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $roles = $this->roles
            ->where('tenant_id', $tenantId)
            ->orderBy('name', 'ASC')
            ->findAll();

        $roles = $this->attachPermissions($roles);

        return $this->response->setJSON([
            'data' => $roles,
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
            'description' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        if ($this->roles->where('tenant_id', $tenantId)->where('name', (string) $input['name'])->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Role name already exists for this tenant.',
            ]);
        }

        $permissionIds = $this->extractPermissionIds($input);
        if ($permissionIds instanceof ResponseInterface) {
            return $permissionIds;
        }

        $roleId = Uuid::v4();

        $this->roles->insert([
            'id' => $roleId,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'description' => $this->toNullableString($input['description'] ?? null),
            'is_system' => 0,
        ]);

        $this->syncRolePermissions($roleId, $permissionIds);

        $role = $this->findRoleById($roleId, $tenantId);

        return $this->response->setStatusCode(201)->setJSON($role);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $role = $this->findRoleById($id, $tenantId);

        if ($role === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Role not found.',
            ]);
        }

        return $this->response->setJSON($role);
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $existing = $this->roles->where('tenant_id', $tenantId)->where('id', $id)->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Role not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'description' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        if (array_key_exists('name', $input)) {
            $newName = trim((string) $input['name']);
            if ($newName !== '' && $newName !== (string) $existing['name']) {
                if ($this->roles->where('tenant_id', $tenantId)->where('name', $newName)->first() !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Role name already exists for this tenant.',
                    ]);
                }
            }
        }

        $updateData = [];
        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $updateData['name'] = (string) $input['name'];
        }

        if (array_key_exists('description', $input)) {
            $updateData['description'] = $this->toNullableString($input['description']);
        }

        if ($updateData !== []) {
            $this->roles->update($id, $updateData);
        }

        if (array_key_exists('permission_ids', $input)) {
            $permissionIds = $this->extractPermissionIds($input);
            if ($permissionIds instanceof ResponseInterface) {
                return $permissionIds;
            }

            $this->syncRolePermissions($id, $permissionIds);
        }

        $role = $this->findRoleById($id, $tenantId);

        return $this->response->setJSON($role);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $role = $this->roles->where('tenant_id', $tenantId)->where('id', $id)->first();

        if ($role === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Role not found.',
            ]);
        }

        if ((bool) ($role['is_system'] ?? false)) {
            return $this->response->setStatusCode(403)->setJSON([
                'message' => 'System roles cannot be deleted.',
            ]);
        }

        $this->roles->delete($id);

        return $this->response->setJSON([
            'message' => 'Role deleted successfully.',
        ]);
    }

    /**
     * @param array<string, mixed> $input
     * @return list<string>|ResponseInterface
     */
    private function extractPermissionIds(array $input): array|ResponseInterface
    {
        $raw = $input['permission_ids'] ?? [];

        if ($raw === null) {
            return [];
        }

        if (! is_array($raw)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'permission_ids' => ['permission_ids must be an array.'],
                ],
            ]);
        }

        $permissionIds = [];
        foreach ($raw as $item) {
            $id = $this->toNullableString($item);
            if ($id !== null) {
                $permissionIds[] = $id;
            }
        }

        $permissionIds = array_values(array_unique($permissionIds));

        if ($permissionIds === []) {
            return [];
        }

        $count = $this->permissions->whereIn('id', $permissionIds)->countAllResults();
        if ($count !== count($permissionIds)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'permission_ids' => ['One or more permissions are invalid.'],
                ],
            ]);
        }

        return $permissionIds;
    }

    /**
     * @param list<string> $permissionIds
     */
    private function syncRolePermissions(string $roleId, array $permissionIds): void
    {
        $db = db_connect();

        $db->table('role_has_permissions')
            ->where('role_id', $roleId)
            ->delete();

        if ($permissionIds === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($permissionIds as $permissionId) {
            $rows[] = [
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $db->table('role_has_permissions')->insertBatch($rows);
    }

    /**
     * @param list<array<string, mixed>> $roles
     * @return list<array<string, mixed>>
     */
    private function attachPermissions(array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        $roleIds = array_map(fn (array $role): string => (string) $role['id'], $roles);

        $rows = db_connect()->table('role_has_permissions rp')
            ->select('rp.role_id, p.id, p.name, p.description, p.resource')
            ->join('permissions p', 'p.id = rp.permission_id', 'inner')
            ->whereIn('rp.role_id', $roleIds)
            ->orderBy('p.resource', 'ASC')
            ->orderBy('p.name', 'ASC')
            ->get()
            ->getResultArray();

        $permissionMap = [];
        foreach ($rows as $row) {
            $roleId = (string) $row['role_id'];
            $permissionMap[$roleId][] = [
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'description' => $this->toNullableString($row['description'] ?? null),
                'resource' => $this->toNullableString($row['resource'] ?? null),
            ];
        }

        $result = [];
        foreach ($roles as $role) {
            $roleId = (string) $role['id'];
            $permissions = $permissionMap[$roleId] ?? [];

            $role['is_system'] = (bool) $role['is_system'];
            $role['permissions'] = $permissions;
            $role['permissions_count'] = count($permissions);
            $result[] = $role;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRoleById(string $id, string $tenantId): ?array
    {
        $role = $this->roles
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if ($role === null) {
            return null;
        }

        $roles = $this->attachPermissions([$role]);
        return $roles[0] ?? null;
    }
}
