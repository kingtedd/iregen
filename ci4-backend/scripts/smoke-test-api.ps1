param(
    [string]$BaseUrl = 'http://127.0.0.1:8081/api/v1',
    [string]$Email = 'admin@iregen.local',
    [System.Security.SecureString]$Password = (ConvertTo-SecureString 'password' -AsPlainText -Force),
    [string]$Tenant = 'default'
)

$ErrorActionPreference = 'Stop'

function Assert-Status {
    param(
        [string]$Label,
        [int]$Status,
        [int[]]$Accepted
    )

    if ($Accepted -notcontains $Status) {
        throw "$Label failed with HTTP $Status"
    }

    Write-Host "OK $Label -> $Status"
}

function Invoke-Json {
    param(
        [string]$Method,
        [string]$Path,
        [hashtable]$Headers,
        $BodyObj = $null,
        [int[]]$Accepted = @(200)
    )

    $uri = "$BaseUrl$Path"
    try {
        if ($null -ne $BodyObj) {
            $json = $BodyObj | ConvertTo-Json -Depth 30 -Compress
            $resp = Invoke-WebRequest -UseBasicParsing -Method $Method -Uri $uri -Headers $Headers -ContentType 'application/json' -Body $json
        } else {
            $resp = Invoke-WebRequest -UseBasicParsing -Method $Method -Uri $uri -Headers $Headers
        }

        Assert-Status "$Method $Path" ([int]$resp.StatusCode) $Accepted
        $content = $resp.Content
    } catch {
        if ($null -eq $_.Exception.Response) {
            throw
        }

        $status = [int]$_.Exception.Response.StatusCode.value__
        $reader = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())
        $content = $reader.ReadToEnd()
        Assert-Status "$Method $Path" $status $Accepted
    }

    if ([string]::IsNullOrWhiteSpace($content)) {
        return $null
    }

    try {
        return ($content | ConvertFrom-Json)
    } catch {
        return $content
    }
}

function Get-EntityId {
    param(
        $Payload,
        [string]$Label
    )

    if ($null -eq $Payload) {
        throw "Missing payload for $Label."
    }

    if ($Payload -is [System.Array]) {
        foreach ($item in $Payload) {
            try {
                return Get-EntityId -Payload $item -Label $Label
            } catch {
                continue
            }
        }
    }

    if ($Payload -is [string]) {
        $trimmed = $Payload.Trim()

        if ($trimmed.StartsWith('{') -or $trimmed.StartsWith('[')) {
            try {
                $parsed = $trimmed | ConvertFrom-Json
                return Get-EntityId -Payload $parsed -Label $Label
            } catch {
                # Ignore parse failure and continue with regex fallback.
            }
        }

        if ($trimmed -match 'id=([0-9a-fA-F\-]{8,})') {
            return $matches[1]
        }
    }

    if ($Payload -is [System.Collections.IDictionary]) {
        if ($Payload.Contains('id')) {
            $id = [string]$Payload['id']
            if (-not [string]::IsNullOrWhiteSpace($id)) {
                return $id
            }
        }

        if ($Payload.Contains('data')) {
            try {
                return Get-EntityId -Payload $Payload['data'] -Label $Label
            } catch {
                # Continue to generic object handling.
            }
        }
    }

    if ($Payload.PSObject) {
        if ($Payload.PSObject.Properties.Match('id').Count -gt 0) {
            $id = [string]$Payload.id
            if (-not [string]::IsNullOrWhiteSpace($id)) {
                return $id
            }
        }

        if ($Payload.PSObject.Properties.Match('data').Count -gt 0) {
            try {
                return Get-EntityId -Payload $Payload.data -Label $Label
            } catch {
                # Continue to error output.
            }
        }
    }

    $raw = $Payload | ConvertTo-Json -Depth 10 -Compress
    throw "Cannot resolve id for $Label. Payload: $raw"
}

$suffix = [guid]::NewGuid().ToString('N').Substring(0, 8)
$tenantId = $null
$menuId = $null
$moduleId = $null
$dataSourceId = $null
$analysisId = $null
$tableViewId = $null
$apiDefId = $null
$manipId = $null
$templateId = $null
$jobId = $null
$notifId = $null
$headers = $null

try {
    $plainPassword = [System.Net.NetworkCredential]::new('', $Password).Password

    $login = Invoke-Json -Method 'POST' -Path '/auth/login' -Headers @{} -BodyObj @{
        email = $Email
        password = $plainPassword
        tenant = $Tenant
    } -Accepted @(200)

    $token = [string]$login.access_token
    if ([string]::IsNullOrWhiteSpace($token)) {
        throw 'JWT token is empty.'
    }

    $headers = @{
        Authorization = "Bearer $token"
        Accept = 'application/json'
    }

    $baseline = @(
        '/auth/me',
        '/users',
        '/roles',
        '/permissions',
        '/modules',
        '/menus',
        '/tenants',
        '/data-sources',
        '/api-definitions',
        '/data-manipulations',
        '/data-analyses',
        '/table-views',
        '/report-templates',
        '/report-jobs',
        '/notifications',
        '/notifications/unread-count'
    )

    foreach ($p in $baseline) {
        $null = Invoke-Json -Method 'GET' -Path $p -Headers $headers -Accepted @(200)
    }

    $tenant = Invoke-Json -Method 'POST' -Path '/tenants' -Headers $headers -BodyObj @{
        name = "Tmp Tenant $suffix"
        slug = "tmp-$suffix"
        domain = $null
        is_active = $true
    } -Accepted @(200, 201)
    $tenantId = Get-EntityId -Payload $tenant -Label 'tenant'

    $null = Invoke-Json -Method 'PUT' -Path "/tenants/$tenantId" -Headers $headers -BodyObj @{
        name = "Tmp Tenant Updated $suffix"
        is_active = $true
    } -Accepted @(200)

    $menu = Invoke-Json -Method 'POST' -Path '/menus' -Headers $headers -BodyObj @{
        name = "Tmp Menu $suffix"
        route = '/tmp-menu'
        icon = 'bolt'
        order = 90
        is_visible = $true
    } -Accepted @(200, 201)
    $menuId = Get-EntityId -Payload $menu -Label 'menu'

    $null = Invoke-Json -Method 'PUT' -Path "/menus/$menuId" -Headers $headers -BodyObj @{
        name = "Tmp Menu Updated $suffix"
        order = 91
        is_visible = $true
    } -Accepted @(200)

    $null = Invoke-Json -Method 'POST' -Path '/menus/reorder' -Headers $headers -BodyObj @{
        items = @(@{
            id = $menuId
            order = 91
        })
    } -Accepted @(200)

    $aliasMenu = Invoke-Json -Method 'POST' -Path '/menu-items' -Headers $headers -BodyObj @{
        name = "Tmp Alias Menu $suffix"
        route = '/tmp-alias'
        order = 92
        is_visible = $true
    } -Accepted @(200, 201)

    $aliasMenuId = Get-EntityId -Payload $aliasMenu -Label 'alias-menu'
    $null = Invoke-Json -Method 'DELETE' -Path "/menu-items/$aliasMenuId" -Headers $headers -Accepted @(200)

    $module = Invoke-Json -Method 'POST' -Path '/modules' -Headers $headers -BodyObj @{
        name = "Tmp Module $suffix"
        slug = "tmp-module-$suffix"
        description = 'smoke'
        version = '1.0.0'
        is_enabled = $true
        config = @{ demo = 'yes' }
    } -Accepted @(200, 201)
    $moduleId = Get-EntityId -Payload $module -Label 'module'

    $null = Invoke-Json -Method 'PATCH' -Path "/modules/$moduleId/toggle" -Headers $headers -BodyObj @{} -Accepted @(200)

    $ds = Invoke-Json -Method 'POST' -Path '/data-sources' -Headers $headers -BodyObj @{
        name = "Tmp DS $suffix"
        type = 'database'
        is_active = $true
        config = @{
            driver = 'mysql'
            host = '127.0.0.1'
            port = 3306
            database = 'iregen_v3'
            username = 'root'
            password = ''
        }
    } -Accepted @(200, 201)
    $dataSourceId = Get-EntityId -Payload $ds -Label 'data-source'

    $null = Invoke-Json -Method 'POST' -Path "/data-sources/$dataSourceId/test" -Headers $headers -BodyObj @{} -Accepted @(200, 422)
    $null = Invoke-Json -Method 'POST' -Path "/data-sources/$dataSourceId/query" -Headers $headers -BodyObj @{ sql = 'SELECT 1 AS one' } -Accepted @(200)

    $apiDef = Invoke-Json -Method 'POST' -Path '/api-definitions' -Headers $headers -BodyObj @{
        name = "Tmp API Def $suffix"
        endpoint = 'http://127.0.0.1:65535/health'
        method = 'GET'
        auth_type = 'none'
        is_active = $true
        description = 'smoke'
        request_template = @{}
        variables = @()
    } -Accepted @(200, 201)
    $apiDefId = Get-EntityId -Payload $apiDef -Label 'api-definition'

    $null = Invoke-Json -Method 'POST' -Path "/api-definitions/$apiDefId/detect-variables" -Headers $headers -BodyObj @{} -Accepted @(200)
    $null = Invoke-Json -Method 'POST' -Path "/api-definitions/$apiDefId/test" -Headers $headers -BodyObj @{ parameters = @{} } -Accepted @(200, 422)
    $null = Invoke-Json -Method 'POST' -Path "/api-definitions/$apiDefId/test-request" -Headers $headers -BodyObj @{ parameter_values = @{} } -Accepted @(200, 422)
    $null = Invoke-Json -Method 'POST' -Path "/api-definitions/$apiDefId/execute" -Headers $headers -BodyObj @{ parameters = @{} } -Accepted @(200, 502)

    $man = Invoke-Json -Method 'POST' -Path '/data-manipulations' -Headers $headers -BodyObj @{
        name = "Tmp Manip $suffix"
        description = 'smoke'
        api_definition_id = $apiDefId
        transformation_rules = @()
        is_active = $true
    } -Accepted @(200, 201)
    $manipId = Get-EntityId -Payload $man -Label 'data-manipulation'

    $null = Invoke-Json -Method 'POST' -Path "/data-manipulations/$manipId/preview" -Headers $headers -BodyObj @{ parameters = @{} } -Accepted @(200)

    $analysis = Invoke-Json -Method 'POST' -Path '/data-analyses' -Headers $headers -BodyObj @{
        name = "Tmp Analysis $suffix"
        description = 'smoke'
        source_type = 'database'
        source_id = $dataSourceId
        filters = @()
        aggregations = @()
        group_by = @()
        order_by = @()
        is_active = $true
    } -Accepted @(200, 201)
    $analysisId = Get-EntityId -Payload $analysis -Label 'data-analysis'

    $null = Invoke-Json -Method 'POST' -Path "/data-analyses/$analysisId/run" -Headers $headers -BodyObj @{ parameters = @{ sql = 'SELECT 1 AS one' } } -Accepted @(200)

    $tv = Invoke-Json -Method 'POST' -Path '/table-views' -Headers $headers -BodyObj @{
        name = "Tmp TableView $suffix"
        description = 'smoke'
        source_type = 'database'
        source_id = $dataSourceId
        columns = @()
        styling = @{}
        default_filters = @()
    } -Accepted @(200, 201)
    $tableViewId = Get-EntityId -Payload $tv -Label 'table-view'

    $null = Invoke-Json -Method 'POST' -Path "/table-views/$tableViewId/data" -Headers $headers -BodyObj @{ parameters = @{ sql = 'SELECT 1 AS one' } } -Accepted @(200)

    $tpl = Invoke-Json -Method 'POST' -Path '/report-templates' -Headers $headers -BodyObj @{
        name = "Tmp Template $suffix"
        description = 'smoke'
        page_size = 'A4'
        orientation = 'portrait'
        include_toc = $true
        is_active = $true
        cover_page = @{}
        header_config = @{}
        footer_config = @{}
        content_blocks = @()
    } -Accepted @(200, 201)
    $templateId = Get-EntityId -Payload $tpl -Label 'report-template'

    $null = Invoke-Json -Method 'POST' -Path "/report-templates/$templateId/preview" -Headers $headers -BodyObj @{} -Accepted @(200)

    $job = Invoke-Json -Method 'POST' -Path '/report-jobs' -Headers $headers -BodyObj @{
        report_template_id = $templateId
        name = "Tmp Job $suffix"
        parameters = @{}
    } -Accepted @(200, 201)
    $jobId = Get-EntityId -Payload $job -Label 'report-job'

    $null = Invoke-Json -Method 'GET' -Path "/report-jobs/$jobId/download" -Headers $headers -Accepted @(200, 422)

    $notif = Invoke-Json -Method 'POST' -Path '/notifications' -Headers $headers -BodyObj @{
        title = "Tmp Notif $suffix"
        message = 'smoke'
        type = 'in_app'
        data = @{ src = 'smoke' }
    } -Accepted @(200, 201)
    $notifId = Get-EntityId -Payload $notif -Label 'notification'

    $null = Invoke-Json -Method 'POST' -Path "/notifications/$notifId/mark-as-read" -Headers $headers -BodyObj @{} -Accepted @(200)
    $null = Invoke-Json -Method 'POST' -Path '/notifications/mark-all-as-read' -Headers $headers -BodyObj @{} -Accepted @(200)
    $null = Invoke-Json -Method 'GET' -Path '/notifications/unread-count' -Headers $headers -Accepted @(200)

    Write-Output 'E2E_SMOKE_OK'
} finally {
    if ($null -ne $headers) {
        if ($notifId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/notifications/$notifId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($jobId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/report-jobs/$jobId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($templateId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/report-templates/$templateId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($tableViewId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/table-views/$tableViewId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($analysisId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/data-analyses/$analysisId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($manipId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/data-manipulations/$manipId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($apiDefId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/api-definitions/$apiDefId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($dataSourceId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/data-sources/$dataSourceId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($moduleId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/modules/$moduleId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($menuId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/menus/$menuId" -Headers $headers -Accepted @(200, 404) } catch {} }
        if ($tenantId) { try { $null = Invoke-Json -Method 'DELETE' -Path "/tenants/$tenantId" -Headers $headers -Accepted @(200, 404) } catch {} }
    }

    Write-Output 'CLEANUP_DONE'
}
