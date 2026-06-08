<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\GlobalVariableModel;
use CodeIgniter\Http\RequestInterface;
use CodeIgniter\Http\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class GlobalVariableController extends ApiBaseController
{
    private GlobalVariableModel $variables;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->variables = new GlobalVariableModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = $this->variables
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('description', $search)
                ->groupEnd();
        }

        $rows = $builder->orderBy('name', 'ASC')->findAll();

        return $this->response->setJSON([
            'data' => $this->variables->normalizeRows($rows),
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
            'type' => 'permit_empty|in_list[string,number,date,datetime,boolean]',
            'value' => 'required',
            'description' => 'permit_empty',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        // Check for duplicate name
        if ($this->variables
            ->where('tenant_id', $tenantId)
            ->where('name', (string) $input['name'])
            ->where('deleted_at', null)
            ->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON([
                'message' => 'Global variable name already exists.',
            ]);
        }

        $variableId = Uuid::v4();

        $this->variables->insert([
            'id' => $variableId,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'type' => (string) ($input['type'] ?? 'string'),
            'value' => (string) $input['value'],
            'description' => (string) ($input['description'] ?? ''),
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
        ]);

        $created = $this->variables->find($variableId);

        return $this->response->setStatusCode(201)->setJSON(
            $this->variables->normalizeRow($created)
        );
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = $this->variables
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Global variable not found.',
            ]);
        }

        return $this->response->setJSON(
            $this->variables->normalizeRow($row)
        );
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->variables
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Global variable not found.',
            ]);
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'type' => 'permit_empty|in_list[string,number,date,datetime,boolean]',
            'value' => 'permit_empty',
            'description' => 'permit_empty',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $name = (string) $input['name'];
            if ($name !== (string) $existing['name']) {
                if ($this->variables
                    ->where('tenant_id', $tenantId)
                    ->where('name', $name)
                    ->where('id !=', $id)
                    ->where('deleted_at', null)
                    ->first() !== null) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'message' => 'Global variable name already exists.',
                    ]);
                }
            }
            $updateData['name'] = $name;
        }

        if (array_key_exists('type', $input)) {
            $updateData['type'] = (string) $input['type'];
        }

        if (array_key_exists('value', $input)) {
            $updateData['value'] = (string) $input['value'];
        }

        if (array_key_exists('description', $input)) {
            $updateData['description'] = (string) $input['description'];
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        if ($updateData !== []) {
            $this->variables->update($id, $updateData);
        }

        $updated = $this->variables->find($id);

        return $this->response->setJSON(
            $this->variables->normalizeRow($updated)
        );
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $variable = $this->variables
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($variable === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Global variable not found.',
            ]);
        }

        $this->variables->delete($id);

        return $this->response->setJSON([
            'message' => 'Global variable deleted.',
        ]);
    }
}
