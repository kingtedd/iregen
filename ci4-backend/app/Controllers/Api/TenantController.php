<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\TenantModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class TenantController extends ApiBaseController
{
    private TenantModel $tenantModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->tenantModel = new TenantModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 15)));
        $offset = ($page - 1) * $perPage;
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = db_connect()->table('tenants t')
            ->select('t.*, (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id AND u.deleted_at IS NULL) as users_count')
            ->where('t.deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('t.name', $search)
                ->orLike('t.slug', $search)
                ->orLike('t.domain', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('t.created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(fn (array $row): array => $this->normalizeTenant($row), $rows);

        return $this->paginatedResponse($items, $total, $page, $perPage);
    }

    public function store()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'required|max_length[255]',
            'slug' => 'permit_empty|max_length[100]|regex_match[/^[a-z0-9\-]+$/]',
            'domain' => 'permit_empty|max_length[255]',
            'is_active' => 'permit_empty',
            'metadata' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $slug = $this->toNullableString($input['slug'] ?? null) ?? $this->slugify((string) $input['name']);
        $slug = $this->nextAvailableSlug($slug);

        $domain = $this->toNullableString($input['domain'] ?? null);
        if ($domain !== null && $this->tenantModel->where('domain', $domain)->where('deleted_at', null)->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Domain is already in use by another tenant.',
            ]);
        }

        $tenantId = Uuid::v4();

        $this->tenantModel->insert([
            'id' => $tenantId,
            'name' => (string) $input['name'],
            'slug' => $slug,
            'domain' => $domain,
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'metadata' => $this->encodeJson($input['metadata'] ?? null),
        ]);

        $tenant = $this->normalizeTenant($this->tenantModel->find($tenantId) ?? []);

        return $this->response->setStatusCode(201)->setJSON($tenant);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $row = db_connect()->table('tenants t')
            ->select('t.*, (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id AND u.deleted_at IS NULL) as users_count')
            ->where('t.id', $id)
            ->where('t.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found.',
            ]);
        }

        return $this->response->setJSON($this->normalizeTenant($row));
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $existing = $this->tenantModel
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'slug' => 'permit_empty|max_length[100]|regex_match[/^[a-z0-9\-]+$/]',
            'domain' => 'permit_empty|max_length[255]',
            'is_active' => 'permit_empty',
            'metadata' => 'permit_empty',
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
                $duplicate = $this->tenantModel
                    ->where('slug', $slug)
                    ->where('id !=', $id)
                    ->where('deleted_at', null)
                    ->first();

                if ($duplicate !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Slug is already in use by another tenant.',
                    ]);
                }

                $updateData['slug'] = $slug;
            }
        }

        if (array_key_exists('domain', $input)) {
            $domain = $this->toNullableString($input['domain']);
            if ($domain !== null) {
                $duplicate = $this->tenantModel
                    ->where('domain', $domain)
                    ->where('id !=', $id)
                    ->where('deleted_at', null)
                    ->first();

                if ($duplicate !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Domain is already in use by another tenant.',
                    ]);
                }
            }

            $updateData['domain'] = $domain;
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        if (array_key_exists('metadata', $input)) {
            $updateData['metadata'] = $this->encodeJson($input['metadata']);
        }

        if ($updateData !== []) {
            $this->tenantModel->update($id, $updateData);
        }

        return $this->show($id);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenant = $this->tenantModel
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($tenant === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found.',
            ]);
        }

        $activeUsers = (int) db_connect()->table('users')
            ->where('tenant_id', $id)
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($activeUsers > 0) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Cannot delete a tenant with active users.',
            ]);
        }

        $this->tenantModel->delete($id);

        return $this->response->setJSON([
            'message' => 'Tenant deleted successfully.',
        ]);
    }

    /**
     * @param array<string, mixed> $tenant
     * @return array<string, mixed>
     */
    private function normalizeTenant(array $tenant): array
    {
        $tenant['is_active'] = (bool) ($tenant['is_active'] ?? false);
        $tenant['users_count'] = (int) ($tenant['users_count'] ?? 0);

        if (isset($tenant['metadata'])) {
            $tenant['metadata'] = $this->decodeJson($tenant['metadata']);
        }

        return $tenant;
    }

    private function nextAvailableSlug(string $baseSlug): string
    {
        $slug = $baseSlug;
        $index = 1;

        while ($this->tenantModel->where('slug', $slug)->where('deleted_at', null)->first() !== null) {
            $slug = $baseSlug . '-' . $index;
            $index++;
        }

        return $slug;
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9\-\s]+/', '', $slug) ?? $slug;
        $slug = preg_replace('/[\s\-]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'tenant';
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }

            json_decode($trimmed, true);
            return json_last_error() === JSON_ERROR_NONE ? $trimmed : null;
        }

        return null;
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }
}
