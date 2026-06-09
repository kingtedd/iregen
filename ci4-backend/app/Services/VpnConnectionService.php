<?php

namespace App\Services;

use App\Models\TenantVpnConnectionModel;
use RuntimeException;

/**
 * VPN Connection Service using Xray-core binary
 * 
 * Manages VPN tunnels to customer servers using Xray pre-compiled binary.
 * Supports multiple protocols: WireGuard, VLESS, VMess, Shadowsocks, Trojan, SOCKS5, HTTP
 */
class VpnConnectionService
{
    private string $xrayBinary;
    private string $configDir;
    private string $logDir;
    private string $pidDir;
    private TenantVpnConnectionModel $vpnModel;

    private string $openvpnBinary;
    private string $openvpnConfigDir;

    public function __construct()
    {
        $this->xrayBinary = ROOTPATH . '../xray/xray.exe';
        $this->openvpnBinary = 'C:\Program Files\OpenVPN\bin\openvpn.exe';
        $this->configDir = WRITEPATH . 'xray/configs';
        $this->logDir = WRITEPATH . 'xray/logs';
        $this->pidDir = WRITEPATH . 'xray/pids';
        $this->openvpnConfigDir = WRITEPATH . 'openvpn/configs';
        $this->vpnModel = new TenantVpnConnectionModel();

        // Ensure directories exist
        foreach ([$this->configDir, $this->logDir, $this->pidDir, $this->openvpnConfigDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    /**
     * Start a VPN tunnel for a tenant
     * 
     * @param string $tenantId
     * @param array $config VPN configuration
     * @return array Tunnel information
     * @throws RuntimeException
     */
    public function startTunnel(string $tenantId, array $config): array
    {
        // Check if tunnel already running
        if ($this->isTunnelRunning($tenantId)) {
            throw new RuntimeException("Tunnel for tenant {$tenantId} is already running");
        }

        $protocol = $config['protocol'] ?? 'socks';
        
        // Handle OpenVPN separately
        if ($protocol === 'openvpn') {
            return $this->startOpenVPNTunnel($tenantId, $config);
        }

        // Generate Xray config for other protocols
        $xrayConfig = $this->generateXrayConfig($config);
        
        // Save config to file
        $configFile = $this->getConfigPath($tenantId);
        file_put_contents($configFile, json_encode($xrayConfig, JSON_PRETTY_PRINT));

        // Start Xray process
        $logFile = $this->getLogPath($tenantId);
        $pidFile = $this->getPidPath($tenantId);

        $command = sprintf(
            'start /B %s -c %s > %s 2>&1',
            escapeshellarg($this->xrayBinary),
            escapeshellarg($configFile),
            escapeshellarg($logFile)
        );

        // Execute command
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException("Failed to start Xray: " . implode("\n", $output));
        }

        // Wait a bit for process to start
        usleep(500000); // 0.5 seconds

        // Get PID (Windows-specific)
        $pid = $this->getXrayPid($tenantId);
        
        if (!$pid) {
            throw new RuntimeException("Xray process not found after start");
        }

        // Save PID
        file_put_contents($pidFile, $pid);

        // Update database
        $this->vpnModel->update($tenantId, [
            'status' => 'connected',
            'last_connected_at' => date('Y-m-d H:i:s'),
            'last_error' => null,
        ]);

        return [
            'tenant_id' => $tenantId,
            'pid' => $pid,
            'status' => 'running',
            'config_file' => $configFile,
            'log_file' => $logFile,
            'protocol' => $protocol,
            'local_port' => $xrayConfig['inbounds'][0]['port'] ?? null,
        ];
    }

    /**
     * Stop a VPN tunnel for a tenant
     * 
     * @param string $tenantId
     * @return bool
     */
    public function stopTunnel(string $tenantId): bool
    {
        $pidFile = $this->getPidPath($tenantId);
        
        if (!file_exists($pidFile)) {
            return false;
        }

        $pid = (int) file_get_contents($pidFile);
        
        if ($pid <= 0) {
            return false;
        }

        // Check if this is an OpenVPN process
        $configFile = $this->getConfigPath($tenantId);
        $isOpenVPN = file_exists($configFile) && strpos(file_get_contents($configFile), 'openvpn') !== false;

        if ($isOpenVPN) {
            // Kill OpenVPN process
            exec("taskkill /PID {$pid} /F", $output, $returnCode);
        } else {
            // Kill Xray process
            exec("taskkill /PID {$pid} /F", $output, $returnCode);
        }
        
        // Clean up PID file
        unlink($pidFile);
        
        // Update database
        $this->vpnModel->update($tenantId, [
            'status' => 'disconnected',
        ]);
        
        return $returnCode === 0;
    }

    /**
     * Check if tunnel is running for a tenant
     * 
     * @param string $tenantId
     * @return bool
     */
    public function isTunnelRunning(string $tenantId): bool
    {
        $pidFile = $this->getPidPath($tenantId);
        
        if (!file_exists($pidFile)) {
            return false;
        }

        $pid = (int) file_get_contents($pidFile);
        
        if ($pid <= 0) {
            return false;
        }

        // Check if process exists (Windows)
        exec("tasklist /FI \"PID eq {$pid}\" /NH", $output);
        
        return !empty($output) && strpos(implode('', $output), (string) $pid) !== false;
    }

    /**
     * Get tunnel status for a tenant
     * 
     * @param string $tenantId
     * @return array
     */
    public function getTunnelStatus(string $tenantId): array
    {
        $isRunning = $this->isTunnelRunning($tenantId);
        $configFile = $this->getConfigPath($tenantId);
        $logFile = $this->getLogPath($tenantId);

        $status = [
            'tenant_id' => $tenantId,
            'status' => $isRunning ? 'running' : 'stopped',
            'config_exists' => file_exists($configFile),
        ];

        if ($isRunning) {
            $pidFile = $this->getPidPath($tenantId);
            $status['pid'] = (int) file_get_contents($pidFile);
        }

        if (file_exists($configFile)) {
            $config = json_decode(file_get_contents($configFile), true);
            $status['protocol'] = $config['outbounds'][0]['protocol'] ?? 'unknown';
            $status['local_port'] = $config['inbounds'][0]['port'] ?? null;
        }

        if (file_exists($logFile)) {
            $status['log_tail'] = $this->getLogTail($logFile, 10);
        }

        return $status;
    }

    /**
     * Generate Xray configuration based on protocol
     * 
     * @param array $config
     * @return array
     * @throws RuntimeException
     */
    private function generateXrayConfig(array $config): array
    {
        $protocol = $config['protocol'] ?? 'socks';
        $localPort = $config['local_port'] ?? $this->allocateLocalPort();

        $xrayConfig = [
            'log' => [
                'loglevel' => 'info',
            ],
            'inbounds' => [
                [
                    'port' => $localPort,
                    'protocol' => 'socks',
                    'settings' => [
                        'udp' => true,
                    ],
                ],
            ],
            'outbounds' => [],
        ];

        // Generate outbound based on protocol
        switch ($protocol) {
            case 'wireguard':
                $xrayConfig['outbounds'][] = $this->generateWireGuardConfig($config);
                break;

            case 'vless':
                $xrayConfig['outbounds'][] = $this->generateVlessConfig($config);
                break;

            case 'vmess':
                $xrayConfig['outbounds'][] = $this->generateVmessConfig($config);
                break;

            case 'shadowsocks':
                $xrayConfig['outbounds'][] = $this->generateShadowsocksConfig($config);
                break;

            case 'trojan':
                $xrayConfig['outbounds'][] = $this->generateTrojanConfig($config);
                break;

            case 'socks':
                $xrayConfig['outbounds'][] = $this->generateSocksConfig($config);
                break;

            case 'http':
                $xrayConfig['outbounds'][] = $this->generateHttpConfig($config);
                break;

            default:
                throw new RuntimeException("Unsupported protocol: {$protocol}");
        }

        return $xrayConfig;
    }

    /**
     * Generate WireGuard outbound config
     */
    private function generateWireGuardConfig(array $config): array
    {
        return [
            'protocol' => 'wireguard',
            'settings' => [
                'secretKey' => $config['private_key'],
                'address' => [$config['local_address'] ?? '10.0.0.2/32'],
                'peers' => [
                    [
                        'publicKey' => $config['public_key'],
                        'endpoint' => $config['server'] . ':' . ($config['port'] ?? 51820),
                        'allowedIPs' => $config['allowed_ips'] ?? ['0.0.0.0/0'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Generate VLESS outbound config
     */
    private function generateVlessConfig(array $config): array
    {
        return [
            'protocol' => 'vless',
            'settings' => [
                'vnext' => [
                    [
                        'address' => $config['server'],
                        'port' => $config['port'] ?? 443,
                        'users' => [
                            [
                                'id' => $config['uuid'],
                                'encryption' => $config['encryption'] ?? 'none',
                                'flow' => $config['flow'] ?? '',
                            ],
                        ],
                    ],
                ],
            ],
            'streamSettings' => [
                'network' => $config['network'] ?? 'tcp',
                'security' => $config['security'] ?? 'tls',
                'tlsSettings' => [
                    'serverName' => $config['sni'] ?? $config['server'],
                ],
            ],
        ];
    }

    /**
     * Generate VMess outbound config
     */
    private function generateVmessConfig(array $config): array
    {
        return [
            'protocol' => 'vmess',
            'settings' => [
                'vnext' => [
                    [
                        'address' => $config['server'],
                        'port' => $config['port'] ?? 443,
                        'users' => [
                            [
                                'id' => $config['uuid'],
                                'alterId' => $config['alter_id'] ?? 0,
                                'security' => $config['security'] ?? 'auto',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Generate Shadowsocks outbound config
     */
    private function generateShadowsocksConfig(array $config): array
    {
        return [
            'protocol' => 'shadowsocks',
            'settings' => [
                'servers' => [
                    [
                        'address' => $config['server'],
                        'port' => $config['port'] ?? 8388,
                        'method' => $config['method'] ?? 'aes-256-gcm',
                        'password' => $config['password'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Generate Trojan outbound config
     */
    private function generateTrojanConfig(array $config): array
    {
        return [
            'protocol' => 'trojan',
            'settings' => [
                'servers' => [
                    [
                        'address' => $config['server'],
                        'port' => $config['port'] ?? 443,
                        'password' => $config['password'],
                    ],
                ],
            ],
            'streamSettings' => [
                'network' => 'tcp',
                'security' => 'tls',
                'tlsSettings' => [
                    'serverName' => $config['sni'] ?? $config['server'],
                ],
            ],
        ];
    }

    /**
     * Generate SOCKS outbound config
     */
    private function generateSocksConfig(array $config): array
    {
        return [
            'protocol' => 'socks',
            'settings' => [
                'servers' => [
                    [
                        'address' => $config['server'],
                        'port' => $config['port'] ?? 1080,
                        'users' => isset($config['username']) ? [
                            [
                                'user' => $config['username'],
                                'pass' => $config['password'],
                            ],
                        ] : [],
                    ],
                ],
            ],
        ];
    }

    /**
     * Generate HTTP outbound config
     */
    private function generateHttpConfig(array $config): array
    {
        return [
            'protocol' => 'http',
            'settings' => [
                'servers' => [
                    [
                        'address' => $config['server'],
                        'port' => $config['port'] ?? 8080,
                        'users' => isset($config['username']) ? [
                            [
                                'user' => $config['username'],
                                'pass' => $config['password'],
                            ],
                        ] : [],
                    ],
                ],
            ],
        ];
    }

    /**
     * Allocate a local port for tunnel
     */
    private function allocateLocalPort(): int
    {
        // Start from 10000 and increment
        $basePort = 10000;
        $port = $basePort;

        while ($port < 65535) {
            // Check if port is available
            $connection = @fsockopen('127.0.0.1', $port);
            if ($connection === false) {
                return $port; // Port is available
            }
            fclose($connection);
            $port++;
        }

        throw new RuntimeException("No available ports");
    }

    /**
     * Get Xray process PID for a tenant
     */
    private function getXrayPid(string $tenantId): ?int
    {
        // Windows: use wmic to find xray process with config file
        $configFile = $this->getConfigPath($tenantId);
        
        exec("wmic process where \"name='xray.exe'\" get ProcessId,CommandLine /format:csv", $output);
        
        foreach ($output as $line) {
            if (strpos($line, $configFile) !== false) {
                // Extract PID from CSV
                $parts = explode(',', $line);
                if (count($parts) >= 2) {
                    return (int) trim($parts[1]);
                }
            }
        }

        return null;
    }

    /**
     * Get last N lines from log file
     */
    private function getLogTail(string $logFile, int $lines = 10): array
    {
        if (!file_exists($logFile)) {
            return [];
        }

        $content = file_get_contents($logFile);
        $allLines = explode("\n", $content);
        
        return array_slice($allLines, -$lines);
    }

    /**
     * Get config file path for a tenant
     */
    private function getConfigPath(string $tenantId): string
    {
        return $this->configDir . "/tenant-{$tenantId}.json";
    }

    /**
     * Get log file path for a tenant
     */
    private function getLogPath(string $tenantId): string
    {
        return $this->logDir . "/tenant-{$tenantId}.log";
    }

    /**
     * Get PID file path for a tenant
     */
    private function getPidPath(string $tenantId): string
    {
        return $this->pidDir . "/tenant-{$tenantId}.pid";
    }

    /**
     * List all active tunnels
     */
    public function listActiveTunnels(): array
    {
        $tunnels = [];
        
        $pidFiles = glob($this->pidDir . '/*.pid');
        
        foreach ($pidFiles as $pidFile) {
            $tenantId = basename($pidFile, '.pid');
            $tunnels[] = $this->getTunnelStatus($tenantId);
        }

        return $tunnels;
    }

    /**
     * Stop all active tunnels
     */
    public function stopAllTunnels(): int
    {
        $count = 0;
        $tunnels = $this->listActiveTunnels();
        
        foreach ($tunnels as $tunnel) {
            if ($tunnel['status'] === 'running') {
                if ($this->stopTunnel($tunnel['tenant_id'])) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Test VPN connection without starting tunnel
     * 
     * @param array $config
     * @return array
     */
    public function testConnection(array $config): array
    {
        try {
            $protocol = $config['protocol'] ?? 'socks';
            
            if ($protocol === 'openvpn') {
                // Test OpenVPN config
                return $this->testOpenVPNConnection($config);
            }
            
            // Generate config to validate
            $xrayConfig = $this->generateXrayConfig($config);
            
            return [
                'ok' => true,
                'message' => 'Configuration is valid',
                'protocol' => $config['protocol'],
                'server' => $config['server'],
                'port' => $config['port'] ?? 'default',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Start OpenVPN tunnel
     */
    private function startOpenVPNTunnel(string $tenantId, array $config): array
    {
        $configFile = $this->getOpenVPNConfigPath($tenantId);
        $logFile = $this->getOpenVPNLogPath($tenantId);
        $pidFile = $this->getPidPath($tenantId);

        // Write OpenVPN config file
        $ovpnContent = $this->generateOpenVPNConfig($config);
        file_put_contents($configFile, $ovpnContent);

        // Start OpenVPN process
        $command = sprintf(
            'start /B "%s" --config "%s" --log "%s"',
            $this->openvpnBinary,
            $configFile,
            $logFile
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException("Failed to start OpenVPN: " . implode("\n", $output));
        }

        // Wait for connection to establish
        sleep(3);

        // Get PID
        $pid = $this->getOpenVPNPid($tenantId);
        
        if (!$pid) {
            throw new RuntimeException("OpenVPN process not found after start");
        }

        // Save PID
        file_put_contents($pidFile, $pid);

        // Update database
        $this->vpnModel->update($tenantId, [
            'status' => 'connected',
            'last_connected_at' => date('Y-m-d H:i:s'),
            'last_error' => null,
        ]);

        return [
            'tenant_id' => $tenantId,
            'pid' => $pid,
            'status' => 'running',
            'config_file' => $configFile,
            'log_file' => $logFile,
            'protocol' => 'openvpn',
        ];
    }

    /**
     * Generate OpenVPN config file content
     */
    private function generateOpenVPNConfig(array $config): string
    {
        $lines = [];
        
        // Basic settings
        $lines[] = "client";
        $lines[] = "dev tun";
        $lines[] = "proto " . ($config['proto'] ?? 'udp');
        $lines[] = "remote " . $config['server'] . " " . ($config['port'] ?? 1194);
        $lines[] = "resolv-retry infinite";
        $lines[] = "nobind";
        $lines[] = "persist-key";
        $lines[] = "persist-tun";
        
        // Authentication
        if (isset($config['auth_user_pass']) && $config['auth_user_pass']) {
            $lines[] = "auth-user-pass";
        }
        
        // Certificates and keys
        if (isset($config['ca'])) {
            $lines[] = "<ca>";
            $lines[] = $config['ca'];
            $lines[] = "</ca>";
        }
        
        if (isset($config['cert'])) {
            $lines[] = "<cert>";
            $lines[] = $config['cert'];
            $lines[] = "</cert>";
        }
        
        if (isset($config['key'])) {
            $lines[] = "<key>";
            $lines[] = $config['key'];
            $lines[] = "</key>";
        }
        
        if (isset($config['tls_auth'])) {
            $lines[] = "key-direction " . ($config['key_direction'] ?? '1');
            $lines[] = "<tls-auth>";
            $lines[] = $config['tls_auth'];
            $lines[] = "</tls-auth>";
        }
        
        // Additional settings
        $lines[] = "remote-cert-tls server";
        $lines[] = "cipher " . ($config['cipher'] ?? 'AES-256-GCM');
        $lines[] = "verb " . ($config['verb'] ?? '3');
        
        // Custom config lines
        if (isset($config['custom']) && is_array($config['custom'])) {
            foreach ($config['custom'] as $line) {
                $lines[] = $line;
            }
        }
        
        return implode("\n", $lines) . "\n";
    }

    /**
     * Get OpenVPN process PID
     */
    private function getOpenVPNPid(string $tenantId): ?int
    {
        $configFile = $this->getOpenVPNConfigPath($tenantId);
        
        exec("wmic process where \"name='openvpn.exe'\" get ProcessId,CommandLine /format:csv", $output);
        
        foreach ($output as $line) {
            if (strpos($line, $configFile) !== false) {
                $parts = explode(',', $line);
                if (count($parts) >= 2) {
                    return (int) trim($parts[1]);
                }
            }
        }

        return null;
    }

    /**
     * Get OpenVPN config file path
     */
    private function getOpenVPNConfigPath(string $tenantId): string
    {
        return $this->openvpnConfigDir . "/tenant-{$tenantId}.ovpn";
    }

    /**
     * Get OpenVPN log file path
     */
    private function getOpenVPNLogPath(string $tenantId): string
    {
        return WRITEPATH . "openvpn/logs/tenant-{$tenantId}.log";
    }

    /**
     * Test OpenVPN connection
     */
    private function testOpenVPNConnection(array $config): array
    {
        // Validate required fields
        if (!isset($config['server'])) {
            return [
                'ok' => false,
                'message' => 'Server address is required',
            ];
        }

        // Check if OpenVPN binary exists
        if (!file_exists($this->openvpnBinary)) {
            return [
                'ok' => false,
                'message' => 'OpenVPN binary not found at: ' . $this->openvpnBinary,
            ];
        }

        // Generate config to validate syntax
        $ovpnContent = $this->generateOpenVPNConfig($config);
        
        return [
            'ok' => true,
            'message' => 'OpenVPN configuration is valid',
            'protocol' => 'openvpn',
            'server' => $config['server'],
            'port' => $config['port'] ?? 1194,
            'proto' => $config['proto'] ?? 'udp',
        ];
    }
}