<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ModuleModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class ModuleController extends ApiBaseController
{
    private ModuleModel $modules;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->modules = new ModuleModel();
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

        $builder = db_connect()->table('modules')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('slug', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('name', 'ASC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->modules->normalizeRows($rows);

        return $this->paginatedResponse($items, $total, $page, $perPage);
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
            'slug' => 'permit_empty|max_length[100]|regex_match[/^[a-z0-9\-]+$/]',
            'description' => 'permit_empty',
            'version' => 'permit_empty|max_length[20]',
            'is_active' => 'permit_empty',
            'is_enabled' => 'permit_empty',
            'config' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $slug = $this->toNullableString($input['slug'] ?? null);
        if ($slug === null) {
            $slug = $this->slugify((string) $input['name']);
        }

        if ($this->modules->where('tenant_id', $tenantId)->where('slug', $slug)->where('deleted_at', null)->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Module slug already exists for this tenant.',
            ]);
        }

        $moduleId = Uuid::v4();

        $this->modules->insert([
            'id' => $moduleId,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'slug' => $slug,
            'description' => $this->toNullableString($input['description'] ?? null),
            'version' => $this->toNullableString($input['version'] ?? null) ?? '1.0.0',
            'is_active' => $this->toBool($input['is_active'] ?? ($input['is_enabled'] ?? true), true) ? 1 : 0,
            'config' => $this->modules->encodeConfig($input['config'] ?? null),
        ]);

        $created = $this->modules->normalizeRow($this->modules->find($moduleId));

        return $this->response->setStatusCode(201)->setJSON($created);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $module = $this->modules
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first();

        if ($module === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Module not found.',
            ]);
        }

        return $this->response->setJSON($this->modules->normalizeRow($module));
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $existing = $this->modules
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Module not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'slug' => 'permit_empty|max_length[100]|regex_match[/^[a-z0-9\-]+$/]',
            'description' => 'permit_empty',
            'version' => 'permit_empty|max_length[20]',
            'is_active' => 'permit_empty',
            'is_enabled' => 'permit_empty',
            'config' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $updateData['name'] = (string) $input['name'];
        }

        if (array_key_exists('slug', $input)) {
            $slug = $this->toNullableString($input['slug']);
            if ($slug !== null) {
                $duplicate = $this->modules
                    ->where('tenant_id', $tenantId)
                    ->where('slug', $slug)
                    ->where('id !=', $id)
                    ->where('deleted_at', null)
                    ->first();

                if ($duplicate !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Module slug already exists for this tenant.',
                    ]);
                }

                $updateData['slug'] = $slug;
            }
        }

        if (array_key_exists('description', $input)) {
            $updateData['description'] = $this->toNullableString($input['description']);
        }

        if (array_key_exists('version', $input)) {
            $updateData['version'] = $this->toNullableString($input['version']) ?? '1.0.0';
        }

        if (array_key_exists('is_active', $input) || array_key_exists('is_enabled', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'] ?? ($input['is_enabled'] ?? false), false) ? 1 : 0;
        }

        if (array_key_exists('config', $input)) {
            $updateData['config'] = $this->modules->encodeConfig($input['config']);
        }

        if ($updateData !== []) {
            $this->modules->update($id, $updateData);
        }

        $updated = $this->modules->normalizeRow($this->modules->find($id));

        return $this->response->setJSON($updated);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $module = $this->modules
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first();

        if ($module === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Module not found.',
            ]);
        }

        $this->modules->delete($id);

        return $this->response->setJSON([
            'message' => 'Module deleted successfully.',
        ]);
    }

    public function toggle(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $module = $this->modules
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->first();

        if ($module === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Module not found.',
            ]);
        }

        $newValue = ! (bool) ($module['is_active'] ?? false);

        $this->modules->update($id, [
            'is_active' => $newValue ? 1 : 0,
        ]);

        return $this->response->setJSON([
            'is_active' => $newValue,
            'is_enabled' => $newValue,
        ]);
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9\-\s]+/', '', $slug) ?? $slug;
        $slug = preg_replace('/[\s\-]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'module';
    }
}
