<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\MenuItemModel;
use App\Models\PermissionModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class MenuItemController extends ApiBaseController
{
    private MenuItemModel $menus;
    private PermissionModel $permissions;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->menus = new MenuItemModel();
        $this->permissions = new PermissionModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $rows = db_connect()->table('menu_items m')
            ->select('m.*, p.id as perm_id, p.name as perm_name, p.description as perm_description, p.resource as perm_resource')
            ->join('permissions p', 'p.id = m.permission_id', 'left')
            ->where('m.tenant_id', $tenantId)
            ->where('m.deleted_at', null)
            ->orderBy('m.order', 'ASC')
            ->orderBy('m.created_at', 'ASC')
            ->get()
            ->getResultArray();

        $items = [];

        foreach ($rows as $row) {
            $normalized = $this->menus->normalizeRow($row);
            if ($normalized === null) {
                continue;
            }

            if (($row['perm_id'] ?? null) !== null) {
                $normalized['permission'] = [
                    'id' => (string) $row['perm_id'],
                    'name' => (string) $row['perm_name'],
                    'description' => $this->toNullableString($row['perm_description'] ?? null),
                    'resource' => $this->toNullableString($row['perm_resource'] ?? null),
                ];
            } else {
                $normalized['permission'] = null;
            }

            unset($normalized['perm_id'], $normalized['perm_name'], $normalized['perm_description'], $normalized['perm_resource']);
            $items[] = $normalized;
        }

        return $this->response->setJSON([
            'data' => $items,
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
            'route' => 'permit_empty|max_length[255]',
            'url' => 'permit_empty|max_length[500]',
            'icon' => 'permit_empty|max_length[100]',
            'order' => 'permit_empty|integer',
            'is_visible' => 'permit_empty',
            'parent_id' => 'permit_empty|max_length[36]',
            'permission_id' => 'permit_empty|max_length[36]',
            'required_permission_id' => 'permit_empty|max_length[36]',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $parentId = $this->toNullableString($input['parent_id'] ?? null);
        if ($parentId !== null && ! $this->menuExists($parentId, $tenantId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Parent menu item not found in this tenant.',
            ]);
        }

        $permissionId = $this->resolvePermissionId($input);
        if ($permissionId !== null && $this->permissions->find($permissionId) === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Permission not found.',
            ]);
        }

        $menuId = Uuid::v4();

        $this->menus->insert([
            'id' => $menuId,
            'tenant_id' => $tenantId,
            'parent_id' => $parentId,
            'permission_id' => $permissionId,
            'name' => (string) $input['name'],
            'route' => $this->toNullableString($input['route'] ?? null),
            'url' => $this->toNullableString($input['url'] ?? null),
            'icon' => $this->toNullableString($input['icon'] ?? null),
            'order' => (int) ($input['order'] ?? 0),
            'is_visible' => $this->toBool($input['is_visible'] ?? true, true) ? 1 : 0,
        ]);

        return $this->show($menuId);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('menu_items m')
            ->select('m.*, p.id as perm_id, p.name as perm_name, p.description as perm_description, p.resource as perm_resource')
            ->join('permissions p', 'p.id = m.permission_id', 'left')
            ->where('m.id', $id)
            ->where('m.tenant_id', $tenantId)
            ->where('m.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Menu item not found.',
            ]);
        }

        $item = $this->menus->normalizeRow($row);

        if (($row['perm_id'] ?? null) !== null) {
            $item['permission'] = [
                'id' => (string) $row['perm_id'],
                'name' => (string) $row['perm_name'],
                'description' => $this->toNullableString($row['perm_description'] ?? null),
                'resource' => $this->toNullableString($row['perm_resource'] ?? null),
            ];
        } else {
            $item['permission'] = null;
        }

        unset($item['perm_id'], $item['perm_name'], $item['perm_description'], $item['perm_resource']);

        return $this->response->setJSON($item);
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->menus
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Menu item not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'route' => 'permit_empty|max_length[255]',
            'url' => 'permit_empty|max_length[500]',
            'icon' => 'permit_empty|max_length[100]',
            'order' => 'permit_empty|integer',
            'is_visible' => 'permit_empty',
            'parent_id' => 'permit_empty|max_length[36]',
            'permission_id' => 'permit_empty|max_length[36]',
            'required_permission_id' => 'permit_empty|max_length[36]',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $updateData['name'] = (string) $input['name'];
        }

        foreach (['route', 'url', 'icon'] as $field) {
            if (array_key_exists($field, $input)) {
                $updateData[$field] = $this->toNullableString($input[$field]);
            }
        }

        if (array_key_exists('order', $input)) {
            $updateData['order'] = (int) $input['order'];
        }

        if (array_key_exists('is_visible', $input)) {
            $updateData['is_visible'] = $this->toBool($input['is_visible'], (bool) ($existing['is_visible'] ?? true)) ? 1 : 0;
        }

        if (array_key_exists('parent_id', $input)) {
            $parentId = $this->toNullableString($input['parent_id']);

            if ($parentId === $id) {
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'Menu item cannot be its own parent.',
                ]);
            }

            if ($parentId !== null && ! $this->menuExists($parentId, $tenantId)) {
                return $this->response->setStatusCode(404)->setJSON([
                    'message' => 'Parent menu item not found in this tenant.',
                ]);
            }

            if ($parentId !== null && $this->wouldCreateCycle($id, $parentId, $tenantId)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'Circular menu hierarchy is not allowed.',
                ]);
            }

            $updateData['parent_id'] = $parentId;
        }

        if (array_key_exists('permission_id', $input) || array_key_exists('required_permission_id', $input)) {
            $permissionId = $this->resolvePermissionId($input);

            if ($permissionId !== null && $this->permissions->find($permissionId) === null) {
                return $this->response->setStatusCode(404)->setJSON([
                    'message' => 'Permission not found.',
                ]);
            }

            $updateData['permission_id'] = $permissionId;
        }

        if ($updateData !== []) {
            $this->menus->update($id, $updateData);
        }

        return $this->show($id);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        if (! $this->menuExists($id, $tenantId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Menu item not found.',
            ]);
        }

        $this->deleteWithChildren($id, $tenantId);

        return $this->response->setJSON([
            'message' => 'Menu item deleted successfully.',
        ]);
    }

    public function reorder()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        $items = $input['items'] ?? null;
        if (! is_array($items) || $items === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'items' => ['Items must be a non-empty array.'],
                ],
            ]);
        }

        foreach ($items as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $id = $this->toNullableString($entry['id'] ?? null);
            if ($id === null) {
                continue;
            }

            $order = (int) ($entry['order'] ?? 0);

            $this->menus
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->set(['order' => $order])
                ->update();
        }

        return $this->response->setJSON([
            'message' => 'Menu order updated.',
        ]);
    }

    private function resolvePermissionId(array $input): ?string
    {
        $required = $this->toNullableString($input['required_permission_id'] ?? null);
        if ($required !== null) {
            return $required;
        }

        return $this->toNullableString($input['permission_id'] ?? null);
    }

    private function menuExists(string $id, string $tenantId): bool
    {
        return $this->menus
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first() !== null;
    }

    private function wouldCreateCycle(string $id, string $newParentId, string $tenantId): bool
    {
        $current = $newParentId;

        while ($current !== null) {
            if ($current === $id) {
                return true;
            }

            $row = $this->menus
                ->select('id, parent_id')
                ->where('id', $current)
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->first();

            if ($row === null) {
                return false;
            }

            $current = $this->toNullableString($row['parent_id'] ?? null);
        }

        return false;
    }

    private function deleteWithChildren(string $id, string $tenantId): void
    {
        $children = $this->menus
            ->select('id')
            ->where('tenant_id', $tenantId)
            ->where('parent_id', $id)
            ->where('deleted_at', null)
            ->findAll();

        foreach ($children as $child) {
            if (! is_array($child) || ! isset($child['id'])) {
                continue;
            }

            $this->deleteWithChildren((string) $child['id'], $tenantId);
        }

        $this->menus->delete($id);
    }
}
