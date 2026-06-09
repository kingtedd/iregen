<?php

namespace App\Controllers\Api;

use App\Models\PermissionModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class PermissionController extends ApiBaseController
{
    protected PermissionModel $permissions;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->permissions = new PermissionModel();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $permissions = $this->permissions
            ->orderBy('resource', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'data' => $permissions,
        ]);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $permission = $this->permissions->find($id);

        if ($permission === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Permission not found.',
            ]);
        }

        return $this->response->setJSON($permission);
    }
}
