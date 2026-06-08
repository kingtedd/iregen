<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiDefinition;
use App\Models\DataSource;
use App\Services\ApiHttpService;
use App\Services\ApiRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiDefinitionController extends Controller
{
    public function __construct(
        private ApiHttpService $httpService,
        private ApiRequestService $requestService
    ) {}

    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $defs = ApiDefinition::where('tenant_id', $tenantId)
            ->with('dataSource:id,name,type')
            ->orderBy('name')
            ->paginate(15);

        // Strip auth_config from listing
        $defs->getCollection()->transform(fn($d) => $this->safeDef($d));

        return response()->json($defs);
    }

    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'name'               => 'required|string|max:255',
            'endpoint'           => 'required|string|max:2048',
            'method'             => 'required|in:GET,POST,PUT,PATCH,DELETE',
            'data_source_id'     => 'nullable|uuid|exists:data_sources,id',
            'parameters'         => 'nullable|array',
            'headers'            => 'nullable|array',
            'auth_type'          => 'nullable|in:none,bearer,api_key,basic',
            'auth_config'        => 'nullable|array',
            'request_template'   => 'nullable|array',
            'variables'          => 'nullable|array',
            'description'        => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate data_source belongs to same tenant
        if ($request->filled('data_source_id')) {
            if (! DataSource::where('id', $request->data_source_id)->where('tenant_id', $tenantId)->exists()) {
                return response()->json(['message' => 'Data source not found in this tenant.'], 404);
            }
        }

        $def = ApiDefinition::create([
            'tenant_id'         => $tenantId,
            'data_source_id'    => $request->data_source_id,
            'name'              => $request->name,
            'endpoint'          => $request->endpoint,
            'method'            => $request->method,
            'parameters'        => $request->parameters,
            'headers'           => $request->headers,
            'auth_type'         => $request->input('auth_type', 'none'),
            'auth_config'       => $request->auth_config,  // encrypted by mutator
            'request_template'  => $request->request_template,
            'variables'         => $request->variables,
            'description'       => $request->description,
            'is_active'         => true,
            'created_by'        => $request->attributes->get('auth_user')->id,
        ]);

        return response()->json($this->safeDef($def->load('dataSource:id,name,type')), 201);
    }

    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $def = ApiDefinition::where('tenant_id', $tenantId)
            ->with('dataSource:id,name,type')
            ->findOrFail($id);
        return response()->json($this->safeDef($def));
    }

    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $def = ApiDefinition::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'              => 'sometimes|required|string|max:255',
            'endpoint'          => 'sometimes|required|string|max:2048',
            'method'            => 'sometimes|required|in:GET,POST,PUT,PATCH,DELETE',
            'parameters'        => 'nullable|array',
            'headers'           => 'nullable|array',
            'auth_type'         => 'nullable|in:none,bearer,api_key,basic',
            'auth_config'       => 'nullable|array',
            'request_template'  => 'nullable|array',
            'variables'         => 'nullable|array',
            'description'       => 'nullable|string|max:1000',
            'is_active'         => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $def->fill($request->only([
            'name', 'endpoint', 'method', 'parameters', 'headers',
            'auth_type', 'is_active', 'request_template', 'variables', 'description'
        ]));
        if ($request->has('auth_config')) {
            $def->auth_config = $request->auth_config;
        }
        $def->save();

        return response()->json($this->safeDef($def->load('dataSource:id,name,type')));
    }

    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        ApiDefinition::where('tenant_id', $tenantId)->findOrFail($id)->delete();
        return response()->json(['message' => 'API definition deleted.']);
    }

    /**
     * Detect variables in request template
     */
    public function detectVariables(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $def = ApiDefinition::where('tenant_id', $tenantId)->findOrFail($id);

        $variables = $def->detectVariables();

        return response()->json([
            'detected_variables' => $variables,
            'count' => count($variables),
        ]);
    }

    /**
     * Test API request with parameter values
     */
    public function testRequest(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $def = ApiDefinition::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'parameter_values' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $parameterValues = $request->input('parameter_values', []);

        $result = $this->requestService->executeRequest($def, $parameterValues);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function test(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $def = ApiDefinition::where('tenant_id', $tenantId)->findOrFail($id);

        $parameters = $request->input('parameters', []);

        // Use new ApiRequestService that returns request details
        $result = $this->requestService->executeRequest($def, $parameters);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function execute(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $def = ApiDefinition::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->findOrFail($id);

        $parameters = $request->input('parameters', []);

        $result = $this->httpService->execute([
            'endpoint'    => $def->endpoint,
            'method'      => $def->method,
            'headers'     => $def->headers ?? [],
            'auth_type'   => $def->auth_type,
            'auth_config' => $def->auth_config ?? [],
        ], $parameters);

        if (! $result['ok']) {
            return response()->json(['message' => $result['message'], 'status' => $result['status']], 502);
        }

        return response()->json([
            'data'       => $result['body'],
            'latency_ms' => $result['latency_ms'],
        ]);
    }

    private function safeDef(ApiDefinition $def): array
    {
        $data = $def->toArray();
        unset($data['auth_config']); // never expose credentials in responses
        return $data;
    }
}

