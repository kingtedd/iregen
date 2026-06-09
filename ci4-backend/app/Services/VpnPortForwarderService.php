<?php

namespace App\Services;

use App\Models\TenantVpnConnectionModel;
use RuntimeException;

/**
 * VPN Port Forwarder Service
 * 
 * Solusi untuk multi-tenant VPN tanpa routing conflict.
 * Menggunakan port forwarding instead of full VPN tunnel.
 * 
 * Setiap tenant dapat unique local port yang di-forward ke remote service via VPN.
 */
class VpnPortForwarderService
{
    private string $openvpnBinary;
    private string $configDir;
    private string $logDir;
    private string $pidDir;
    private TenantVpnConnectionModel $vpnModel;
    
    private int $basePort = 20000; // Start port allocation from here
    private array $activeForwards = [];

    public function __construct()
    {
        $this->openvpnBinary = 'C:\Program Files\OpenVPN\bin\openvpn.exe';
        $this->configDir = WRITEPATH . 'vpn/configs';
        $this->logDir = WRITEPATH . 'vpn/logs';
        $this->pidDir = WRITEPATH . 'vpn/pids';
        $this->vpnModel = new TenantVpnConnectionModel();

        // Ensure directories exist
        foreach ([$this->configDir, $this->logDir, $this->pidDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    /**
     * Create port forward for a tenant
     * 
     * @param string $tenantId
     * @param array $config VPN config + target service
     * @return array Forward information
     */
    public function createForward(string $tenantId, array $config): array
    {
        // Allocate unique local port
        $localPort = $this->allocatePort($tenantId);
        
        // Generate OpenVPN config with route-nopull (no routing changes)
        $ovpnConfig = $this->generateOpenVPNConfig($config);
        $configFile = $this->getConfigPath($tenantId);
        file_put_contents($configFile, $ovpnConfig);
        
        // Create auth file if needed
        $authFile = null;
        if (isset($config['username']) && isset($config['password'])) {
            $authFile = $this->configDir . "/auth-{$tenantId}.txt";
            file_put_contents($authFile, $config['username'] . "\n" . $config['password'] . "\n");
        }
        
        // Start OpenVPN with management interface
        $logFile = $this->getLogPath($tenantId);
        $managementPort = $this->allocateManagementPort($tenantId);
        
        $command = sprintf(
            'start /B "%s" --config "%s" --management 127.0.0.1 %d --management-hold --route-nopull --route-noexec --log "%s"',
            $this->openvpnBinary,
            $configFile,
            $managementPort,
            $logFile
        );
        
        if ($authFile) {
            $command .= ' --auth-user-pass "' . $authFile . '"';
        }
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new RuntimeException("Failed to start OpenVPN: " . implode("\n", $output));
        }
        
        // Wait for OpenVPN to start
        sleep(2);
        
        // Connect via management interface and release hold
        $connected = $this->connectViaManagement($managementPort);
        
        if (!$connected) {
            throw new RuntimeException("Failed to establish VPN connection");
        }
        
        // Wait for VPN to connect
        sleep(3);
        
        // Get VPN interface IP
        $vpnIp = $this->getVpnInterfaceIp($logFile);
        
        if (!$vpnIp) {
            throw new RuntimeException("Failed to get VPN interface IP");
        }
        
        // Create port forward using netsh or socat
        $remoteHost = $config['remote_host'] ?? '10.0.0.100';
        $remotePort = $config['remote_port'] ?? 3306;
        
        $forwardPid = $this->createPortForward($localPort, $vpnIp, $remoteHost, $remotePort);
        
        // Save forward info
        $this->activeForwards[$tenantId] = [
            'local_port' => $localPort,
            'remote_host' => $remoteHost,
            'remote_port' => $remotePort,
            'vpn_ip' => $vpnIp,
            'management_port' => $managementPort,
            'forward_pid' => $forwardPid,
        ];
        
        // Update database
        $this->vpnModel->update($tenantId, [
            'status' => 'connected',
            'last_connected_at' => date('Y-m-d H:i:s'),
            'last_error' => null,
        ]);
        
        return [
            'tenant_id' => $tenantId,
            'local_port' => $localPort,
            'remote_host' => $remoteHost,
            'remote_port' => $remotePort,
            'vpn_ip' => $vpnIp,
            'connection_string' => "127.0.0.1:{$localPort}",
        ];
    }

    /**
     * Stop port forward for a tenant
     */
    public function stopForward(string $tenantId): bool
    {
        if (!isset($this->activeForwards[$tenantId])) {
            return false;
        }
        
        $forward = $this->activeForwards[$tenantId];
        
        // Stop port forward process
        if (isset($forward['forward_pid'])) {
            exec("taskkill /PID {$forward['forward_pid']} /F");
        }
        
        // Disconnect VPN via management interface
        $this->disconnectViaManagement($forward['management_port']);
        
        // Cleanup files
        $configFile = $this->getConfigPath($tenantId);
        $authFile = $this->configDir . "/auth-{$tenantId}.txt";
        
        if (file_exists($configFile)) {
            unlink($configFile);
        }
        if (file_exists($authFile)) {
            unlink($authFile);
        }
        
        // Remove from active forwards
        unset($this->activeForwards[$tenantId]);
        
        // Update database
        $this->vpnModel->update($tenantId, [
            'status' => 'disconnected',
        ]);
        
        return true;
    }

    /**
     * Get connection info for a tenant
     */
    public function getConnectionInfo(string $tenantId): ?array
    {
        return $this->activeForwards[$tenantId] ?? null;
    }

    /**
     * Allocate unique local port for tenant
     */
    private function allocatePort(string $tenantId): int
    {
        $port = $this->basePort;
        
        while ($port < 65535) {
            // Check if port is available
            $connection = @fsockopen('127.0.0.1', $port, $errno, $errstr, 1);
            if ($connection === false) {
                return $port; // Port is available
            }
            fclose($connection);
            $port++;
        }
        
        throw new RuntimeException("No available ports");
    }

    /**
     * Allocate management port for OpenVPN
     */
    private function allocateManagementPort(string $tenantId): int
    {
        // Use port range 7500-7600 for management interfaces
        $baseManagementPort = 7500;
        $tenantHash = crc32($tenantId) % 100;
        return $baseManagementPort + $tenantHash;
    }

    /**
     * Generate OpenVPN config with route-nopull
     */
    private function generateOpenVPNConfig(array $config): string
    {
        $lines = [];
        
        // Basic settings
        $lines[] = "client";
        $lines[] = "dev tun";
        $lines[] = "proto " . ($config['proto'] ?? 'tcp');
        $lines[] = "remote " . $config['server'] . " " . ($config['port'] ?? 443);
        $lines[] = "resolv-retry infinite";
        $lines[] = "nobind";
        $lines[] = "persist-key";
        $lines[] = "persist-tun";
        
        // Don't pull routes (prevent routing conflicts)
        $lines[] = "route-nopull";
        $lines[] = "route-noexec";
        
        // Certificates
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
        
        if (isset($config['tls_crypt_v2'])) {
            $lines[] = "<tls-crypt-v2>";
            $lines[] = $config['tls_crypt_v2'];
            $lines[] = "</tls-crypt-v2>";
        }
        
        // Additional settings
        $lines[] = "remote-cert-tls server";
        $lines[] = "cipher " . ($config['cipher'] ?? 'AES-256-GCM');
        $lines[] = "verb " . ($config['verb'] ?? '3');
        
        return implode("\n", $lines) . "\n";
    }

    /**
     * Connect via OpenVPN management interface
     */
    private function connectViaManagement(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 5);
        
        if (!$socket) {
            return false;
        }
        
        // Release hold and start connection
        fwrite($socket, "hold release\n");
        
        // Wait for connection
        $timeout = time() + 10;
        while (time() < $timeout) {
            $line = fgets($socket);
            if (strpos($line, 'CONNECTED') !== false) {
                fclose($socket);
                return true;
            }
            usleep(100000); // 100ms
        }
        
        fclose($socket);
        return false;
    }

    /**
     * Disconnect via OpenVPN management interface
     */
    private function disconnectViaManagement(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 5);
        
        if (!$socket) {
            return false;
        }
        
        fwrite($socket, "signal SIGTERM\n");
        fclose($socket);
        
        return true;
    }

    /**
     * Get VPN interface IP from log file
     */
    private function getVpnInterfaceIp(string $logFile): ?string
    {
        if (!file_exists($logFile)) {
            return null;
        }
        
        $content = file_get_contents($logFile);
        
        // Look for ifconfig line
        if (preg_match('/ifconfig (\d+\.\d+\.\d+\.\d+)/', $content, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    /**
     * Create port forward using netsh or socat
     */
    private function createPortForward(int $localPort, string $vpnIp, string $remoteHost, int $remotePort): int
    {
        // For Windows, use netsh portproxy
        // netsh interface portproxy add v4tov4 listenport=20001 listenaddress=127.0.0.1 connectport=3306 connectaddress=10.0.0.100
        
        $command = sprintf(
            'netsh interface portproxy add v4tov4 listenport=%d listenaddress=127.0.0.1 connectport=%d connectaddress=%s',
            $localPort,
            $remotePort,
            $remoteHost
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new RuntimeException("Failed to create port forward: " . implode("\n", $output));
        }
        
        // Return a pseudo PID (netsh portproxy doesn't have a process)
        return $localPort;
    }

    /**
     * Remove port forward
     */
    private function removePortForward(int $localPort): bool
    {
        $command = sprintf(
            'netsh interface portproxy delete v4tov4 listenport=%d listenaddress=127.0.0.1',
            $localPort
        );
        
        exec($command, $output, $returnCode);
        
        return $returnCode === 0;
    }

    /**
     * Get config file path for a tenant
     */
    private function getConfigPath(string $tenantId): string
    {
        return $this->configDir . "/tenant-{$tenantId}.ovpn";
    }

    /**
     * Get log file path for a tenant
     */
    private function getLogPath(string $tenantId): string
    {
        return $this->logDir . "/tenant-{$tenantId}.log";
    }

    /**
     * List all active forwards
     */
    public function listActiveForwards(): array
    {
        return $this->activeForwards;
    }

    /**
     * Stop all active forwards
     */
    public function stopAllForwards(): int
    {
        $count = 0;
        
        foreach (array_keys($this->activeForwards) as $tenantId) {
            if ($this->stopForward($tenantId)) {
                $count++;
            }
        }
        
        return $count;
    }
}
