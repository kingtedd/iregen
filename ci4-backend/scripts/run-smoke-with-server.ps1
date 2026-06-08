param(
    [string]$PhpExe = 'C:\xampp\php\php.exe',
    [string]$BindAddress = '127.0.0.1',
    [int]$Port = 8081,
    [string]$Email = 'admin@iregen.local',
    [System.Security.SecureString]$Password = (ConvertTo-SecureString 'password' -AsPlainText -Force),
    [string]$Tenant = 'default',
    [switch]$KeepServerRunning
)

$ErrorActionPreference = 'Stop'

function Test-PortOpen {
    param(
        [string]$TargetAddress,
        [int]$Port,
        [int]$TimeoutMs = 500
    )

    $client = [System.Net.Sockets.TcpClient]::new()

    try {
        $iar = $client.BeginConnect($TargetAddress, $Port, $null, $null)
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

function Wait-Port {
    param(
        [string]$TargetAddress,
        [int]$Port,
        [int]$TimeoutSeconds = 40
    )

    $deadline = (Get-Date).AddSeconds($TimeoutSeconds)

    while ((Get-Date) -lt $deadline) {
        if (Test-PortOpen -TargetAddress $TargetAddress -Port $Port) {
            return $true
        }

        Start-Sleep -Milliseconds 350
    }

    return $false
}

if (-not (Test-Path -Path $PhpExe)) {
    throw "PHP executable not found: $PhpExe"
}

$projectRoot = Split-Path -Parent $PSScriptRoot
$serverProcess = $null
$startedByScript = $false
$baseUrl = 'http://{0}:{1}/api/v1' -f $BindAddress, $Port
$endpoint = '{0}:{1}' -f $BindAddress, $Port

Push-Location $projectRoot

try {
    if (-not (Test-PortOpen -TargetAddress $BindAddress -Port $Port)) {
        $serverServeArguments = @('spark', 'serve', '--host', $BindAddress, '--port', [string]$Port)
        $serverProcess = Start-Process -FilePath $PhpExe -ArgumentList $serverServeArguments -WorkingDirectory $projectRoot -PassThru -WindowStyle Hidden
        $startedByScript = $true

        if (-not (Wait-Port -TargetAddress $BindAddress -Port $Port -TimeoutSeconds 45)) {
            throw "CI4 server did not start on $endpoint"
        }

        Write-Host "CI4 server started on $endpoint (PID $($serverProcess.Id))."
    } else {
        Write-Host "CI4 server already running on $endpoint."
    }

    & "$PSScriptRoot\smoke-test-api.ps1" -BaseUrl $baseUrl -Email $Email -Password $Password -Tenant $Tenant
} finally {
    Pop-Location

    if ($startedByScript -and -not $KeepServerRunning) {
        if ($null -ne $serverProcess -and -not $serverProcess.HasExited) {
            Stop-Process -Id $serverProcess.Id -Force
            Write-Host "CI4 server stopped (PID $($serverProcess.Id))."
        }
    }
}
