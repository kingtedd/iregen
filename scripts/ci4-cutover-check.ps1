param(
    [string]$PhpExe = 'C:\xampp\php\php.exe',
    [string]$BindAddress = '127.0.0.1',
    [int]$Port = 8081,
    [string]$Email = 'admin@iregen.local',
    [System.Security.SecureString]$Password = (ConvertTo-SecureString 'password' -AsPlainText -Force),
    [string]$Tenant = 'default'
)

$ErrorActionPreference = 'Stop'

function Test-PortOpen {
    param(
        [string]$TargetAddress,
        [int]$TargetPort,
        [int]$TimeoutMs = 500
    )

    $client = [System.Net.Sockets.TcpClient]::new()

    try {
        $iar = $client.BeginConnect($TargetAddress, $TargetPort, $null, $null)
        $connected = $iar.AsyncWaitHandle.WaitOne($TimeoutMs, $false)

        if (-not $connected) {
            return $false
        }

        $null = $client.EndConnect($iar)
        return $true
    } catch {
        return $false
    } finally {
        $client.Close()
    }
}

$repoRoot = Split-Path -Parent $PSScriptRoot
$baseUrl = 'http://{0}:{1}/api/v1' -f $BindAddress, $Port

Push-Location $repoRoot

try {
    Write-Host '[1/4] Build Vue SPA assets...'
    npm run build

    Write-Host '[2/4] Ensure CI4 server is running and run smoke tests...'
    & "$repoRoot\ci4-backend\scripts\run-smoke-with-server.ps1" -PhpExe $PhpExe -BindAddress $BindAddress -Port $Port -Email $Email -Password $Password -Tenant $Tenant -KeepServerRunning

    if (-not (Test-PortOpen -TargetAddress $BindAddress -TargetPort $Port)) {
        throw ('CI4 server is not reachable at {0}:{1}' -f $BindAddress, $Port)
    }

    Write-Host '[3/4] Check CI4 health endpoint...'
    $health = Invoke-WebRequest -UseBasicParsing -Uri "$baseUrl/health"
    if ([int]$health.StatusCode -ne 200) {
        throw "Health check failed with HTTP $($health.StatusCode)"
    }

    Write-Host '[4/4] CI4 cutover checks completed.'

    Write-Host 'CI4_CUTOVER_CHECK_OK'
} finally {
    Pop-Location
}
