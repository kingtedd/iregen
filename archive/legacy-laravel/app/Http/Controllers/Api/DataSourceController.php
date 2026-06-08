<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataSource;
use App\Services\DatabaseConnectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DataSourceController extends Controller
{
    public function __construct(private DatabaseConnectionService $dbService) {}

    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $sources = DataSource::where('tenant_id', $tenantId)
            ->withCount('apiDefinitions')
            ->orderBy('name')
            ->paginate(15);

        // Strip encrypted config from listing
        $sources->getCollection()->transform(fn($s) => $this->safeSource($s));

        return response()->json($sources);
    }

    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'name'   => 'required|string|max:255',
            'type'   => 'required|in:database,api',
            'config' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->type === 'database') {
            $v2 = Validator::make($request->config, [
                'driver'   => 'required|in:mysql,pgsql,sqlsrv,sqlite',
                'host'     => 'required_unless:driver,sqlite|string',
                'port'     => 'nullable|integer',
                'database' => 'required|string',
                'username' => 'required_unless:driver,sqlite|string',
                'password' => 'nullable|string',
            ]);
            if ($v2->fails()) {
                return response()->json(['errors' => $v2->errors()], 422);
            }
        }

        if (DataSource::where('tenant_id', $tenantId)->where('name', $request->name)->exists()) {
            return response()->json(['message' => 'Data source name already exists.'], 409);
        }

        $source = DataSource::create([
            'tenant_id'  => $tenantId,
            'name'       => $request->name,
            'type'       => $request->type,
            'config'     => $request->config,  // encrypted by model mutator
            'is_active'  => true,
            'created_by' => $request->attributes->get('auth_user')->id,
        ]);

        return response()->json($this->safeSource($source), 201);
    }

    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $source = DataSource::where('tenant_id', $tenantId)->withCount('apiDefinitions')->findOrFail($id);
        return response()->json($this->safeSource($source));
    }

    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $source = DataSource::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'      => 'sometimes|required|string|max:255',
            'config'    => 'sometimes|required|array',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->filled('name') && $request->name !== $source->name) {
            if (DataSource::where('tenant_id', $tenantId)->where('name', $request->name)->exists()) {
                return response()->json(['message' => 'Data source name already exists.'], 409);
            }
        }

        if ($request->has('name'))      $source->name      = $request->name;
        if ($request->has('config'))    $source->config    = $request->config;
        if ($request->has('is_active')) $source->is_active = $request->is_active;
        $source->save();

        return response()->json($this->safeSource($source));
    }

    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $source = DataSource::where('tenant_id', $tenantId)->findOrFail($id);
        $source->delete();
        return response()->json(['message' => 'Data source deleted.']);
    }

    public function test(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $source = DataSource::where('tenant_id', $tenantId)->findOrFail($id);

        if ($source->type !== 'database') {
            return response()->json(['message' => 'Test connection is only supported for database sources.'], 422);
        }

        $result = $this->dbService->test($source->config);

        $source->update([
            'last_tested_at'     => now(),
            'last_test_ok'       => $result['ok'],
            'last_test_message'  => $result['message'],
        ]);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function query(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $source = DataSource::where('tenant_id', $tenantId)->findOrFail($id);

        if ($source->type !== 'database') {
            return response()->json(['message' => 'Query is only supported for database sources.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'sql' => 'required|string|min:7',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $result = $this->dbService->query($source->config, $request->sql);
            return response()->json($result);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Query failed: ' . $e->getMessage()], 500);
        }
    }

    /** Return source without exposing decrypted credentials */
    private function safeSource(DataSource $source): array
    {
        $data = $source->toArray();
        // Expose only non-sensitive config keys for database sources
        if ($source->type === 'database') {
            $cfg = $source->config;
            $data['config'] = [
                'driver'   => $cfg['driver']   ?? null,
                'host'     => $cfg['host']     ?? null,
                'port'     => $cfg['port']     ?? null,
                'database' => $cfg['database'] ?? null,
                'username' => $cfg['username'] ?? null,
                // password intentionally excluded
            ];
        } else {
            unset($data['config']); // hide API credentials entirely
        }
        return $data;
    }
}
