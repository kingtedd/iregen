<?php

namespace App\Controllers\Api;

use App\Models\TenantVpnConnectionModel;
use App\Services\VpnConnectionService;
use CodeIgniter\HTTP\ResponseInterface;

class VpnConnectionController extends ApiBaseController
{
    protected TenantVpnConnectionModel $vpnModel;
    protected VpnConnectionService $vpnService;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->vpnModel = new TenantVpnConnectionModel();
        $this->vpnService = new VpnConnectionService();
    }

    /**
     * List all VPN connections for current tenant
     */
    public function index()
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connections = $this->vpnModel->getByTenantId($user['tenant_id']);

        // Decrypt config for each connection
        foreach ($connections as &$conn) {
            if (!empty($conn['config'])) {
                $conn['config'] = $this->vpnModel->decryptConfig($conn['config']);
            }
            
            // Get tunnel status
            $status = $this->vpnService->getTunnelStatus($conn['id']);
            $conn['tunnel_status'] = $status['status'];
            $conn['tunnel_pid'] = $status['pid'] ?? null;
        }

        return $this->respond([
            'success' => true,
            'data' => $connections,
        ]);
    }

    /**
     * Get single VPN connection
     */
    public function show($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        // Decrypt config
        if (!empty($connection['config'])) {
            $connection['config'] = $this->vpnModel->decryptConfig($connection['config']);
        }

        // Get tunnel status
        $status = $this->vpnService->getTunnelStatus($connection['id']);
        $connection['tunnel_status'] = $status['status'];
        $connection['tunnel_pid'] = $status['pid'] ?? null;
        $connection['tunnel_logs'] = $status['logs'] ?? [];

        return $this->respond([
            'success' => true,
            'data' => $connection,
        ]);
    }

    /**
     * Create new VPN connection
     */
    public function create()
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $rules = [
            'name' => 'required|max_length[255]',
            'protocol' => 'required|in_list[wireguard,vless,vmess,shadowsocks,trojan,socks,http]',
            'server' => 'required|max_length[255]',
            'port' => 'permit_empty|integer',
            'config' => 'required|array',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $data = $this->request->getJSON(true);
        
        // Encrypt config
        $data['config'] = $this->vpnModel->encryptConfig($data['config']);
        $data['tenant_id'] = $user['tenant_id'];
        $data['status'] = 'disconnected';
        $data['auto_connect'] = $data['auto_connect'] ?? 0;

        $id = $this->vpnModel->insert($data);

        if ($id === false) {
            return $this->failServerError('Failed to create VPN connection');
        }

        $connection = $this->vpnModel->find($id);
        $connection['config'] = $this->vpnModel->decryptConfig($connection['config']);

        return $this->respondCreated([
            'success' => true,
            'data' => $connection,
            'message' => 'VPN connection created successfully',
        ]);
    }

    /**
     * Update VPN connection
     */
    public function update($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        $rules = [
            'name' => 'permit_empty|max_length[255]',
            'protocol' => 'permit_empty|in_list[wireguard,vless,vmess,shadowsocks,trojan,socks,http]',
            'server' => 'permit_empty|max_length[255]',
            'port' => 'permit_empty|integer',
            'config' => 'permit_empty|array',
            'auto_connect' => 'permit_empty|in_list[0,1]',
        ];

        if (!$this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $data = $this->request->getJSON(true);
        
        // Encrypt config if provided
        if (isset($data['config'])) {
            $data['config'] = $this->vpnModel->encryptConfig($data['config']);
        }

        $updated = $this->vpnModel->update($id, $data);

        if (!$updated) {
            return $this->failServerError('Failed to update VPN connection');
        }

        $connection = $this->vpnModel->find($id);
        $connection['config'] = $this->vpnModel->decryptConfig($connection['config']);

        return $this->respond([
            'success' => true,
            'data' => $connection,
            'message' => 'VPN connection updated successfully',
        ]);
    }

    /**
     * Delete VPN connection
     */
    public function delete($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        // Stop tunnel if running
        $this->vpnService->stopTunnel($id);

        $deleted = $this->vpnModel->delete($id);

        if (!$deleted) {
            return $this->failServerError('Failed to delete VPN connection');
        }

        return $this->respond([
            'success' => true,
            'message' => 'VPN connection deleted successfully',
        ]);
    }

    /**
     * Start VPN tunnel
     */
    public function start($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        try {
            $config = $this->vpnModel->decryptConfig($connection['config']);
            $config['protocol'] = $connection['protocol'];
            $config['server'] = $connection['server'];
            $config['port'] = $connection['port'];

            $result = $this->vpnService->startTunnel($id, $config);

            return $this->respond([
                'success' => true,
                'data' => $result,
                'message' => 'VPN tunnel started successfully',
            ]);
        } catch (\Exception $e) {
            $this->vpnModel->updateStatus($id, 'error', $e->getMessage());
            
            return $this->failServerError('Failed to start tunnel: ' . $e->getMessage());
        }
    }

    /**
     * Stop VPN tunnel
     */
    public function stop($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        $stopped = $this->vpnService->stopTunnel($id);

        if (!$stopped) {
            return $this->failServerError('Failed to stop tunnel or tunnel not running');
        }

        return $this->respond([
            'success' => true,
            'message' => 'VPN tunnel stopped successfully',
        ]);
    }

    /**
     * Get tunnel status
     */
    public function status($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        $status = $this->vpnService->getTunnelStatus($id);

        return $this->respond([
            'success' => true,
            'data' => $status,
        ]);
    }

    /**
     * Test VPN connection
     */
    public function test($id = null)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $connection = $this->vpnModel->find($id);
        
        if (!$connection || $connection['tenant_id'] !== $user['tenant_id']) {
            return $this->failNotFound('VPN connection not found');
        }

        try {
            $config = $this->vpnModel->decryptConfig($connection['config']);
            $config['protocol'] = $connection['protocol'];
            $config['server'] = $connection['server'];
            $config['port'] = $connection['port'];

            $result = $this->vpnService->testConnection($id, $config);

            return $this->respond([
                'success' => true,
                'data' => $result,
                'message' => 'Connection test completed',
            ]);
        } catch (\Exception $e) {
            return $this->failServerError('Connection test failed: ' . $e->getMessage());
        }
    }

    /**
     * List all active tunnels
     */
    public function active()
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return $this->failUnauthorized('Authentication required');
        }

        $tunnels = $this->vpnService->listActiveTunnels();

        // Filter by tenant
        $tunnels = array_filter($tunnels, function($tunnel) use ($user) {
            $connection = $this->vpnModel->find($tunnel['tenant_id']);
            return $connection && $connection['tenant_id'] === $user['tenant_id'];
        });

        return $this->respond([
            'success' => true,
            'data' => array_values($tunnels),
        ]);
    }
}
