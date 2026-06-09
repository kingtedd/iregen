<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantVpnConnectionModel extends Model
{
    protected $table = 'tenant_vpn_connections';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    protected $allowedFields = [
        'tenant_id',
        'name',
        'protocol',
        'server',
        'port',
        'config',
        'status',
        'last_connected_at',
        'last_error',
        'auto_connect',
    ];

    protected $validationRules = [
        'tenant_id' => 'required|integer',
        'name' => 'required|max_length[255]',
        'protocol' => 'required|in_list[wireguard,vless,vmess,shadowsocks,trojan,socks,http,openvpn]',
        'server' => 'required|max_length[255]',
        'port' => 'permit_empty|integer',
        'config' => 'permit_empty',
        'status' => 'in_list[disconnected,connecting,connected,error]',
        'auto_connect' => 'in_list[0,1]',
    ];

    protected $validationMessages = [
        'tenant_id' => [
            'required' => 'Tenant ID is required',
            'integer' => 'Tenant ID must be an integer',
        ],
        'name' => [
            'required' => 'Connection name is required',
            'max_length' => 'Connection name cannot exceed 255 characters',
        ],
        'protocol' => [
            'required' => 'Protocol is required',
            'in_list' => 'Protocol must be one of: wireguard, vless, vmess, shadowsocks, trojan, socks, http',
        ],
        'server' => [
            'required' => 'Server address is required',
            'max_length' => 'Server address cannot exceed 255 characters',
        ],
    ];

    /**
     * Get VPN connections by tenant ID
     */
    public function getByTenantId(int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)
                    ->where('deleted_at', null)
                    ->findAll();
    }

    /**
     * Get active VPN connections (auto_connect = 1)
     */
    public function getActiveConnections(): array
    {
        return $this->where('auto_connect', 1)
                    ->where('deleted_at', null)
                    ->findAll();
    }

    /**
     * Update connection status
     */
    public function updateStatus(int $id, string $status, ?string $error = null): bool
    {
        $data = [
            'status' => $status,
        ];

        if ($status === 'connected') {
            $data['last_connected_at'] = date('Y-m-d H:i:s');
            $data['last_error'] = null;
        } elseif ($error !== null) {
            $data['last_error'] = $error;
        }

        return $this->update($id, $data);
    }

    /**
     * Encrypt config before saving
     */
    public function encryptConfig(array $config): string
    {
        $key = env('encryption.key');
        $json = json_encode($config);
        
        return base64_encode(openssl_encrypt($json, 'AES-256-CBC', $key, 0, substr(md5($key), 0, 16)));
    }

    /**
     * Decrypt config after loading
     */
    public function decryptConfig(string $encrypted): array
    {
        $key = env('encryption.key');
        $decrypted = openssl_decrypt(base64_decode($encrypted), 'AES-256-CBC', $key, 0, substr(md5($key), 0, 16));
        
        return json_decode($decrypted, true) ?? [];
    }
}
