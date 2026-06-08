<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataAnalysis;
use App\Services\SourceResolverService;
use Illuminate\Http\Request;

class DataAnalysisController extends Controller
{
    public function __construct(private SourceResolverService $resolver) {}

    // GET /data-analyses
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $query = DataAnalysis::where('tenant_id', $tenantId)->latest();

        if ($s = $request->query('search')) {
            $query->where('name', 'like', "%$s%");
        }

        return response()->json($query->paginate(20));
    }

    // POST /data-analyses
    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string',
            'source_type'    => 'required|in:database,api,manipulation,analysis',
            'source_id'      => 'required|uuid',
            'filters'        => 'nullable|array',
            'aggregations'   => 'nullable|array',
            'group_by'       => 'nullable|array',
            'order_by'       => 'nullable|array',
            'is_active'      => 'boolean',
        ]);

        $analysis = DataAnalysis::create([
            ...$validated,
            'tenant_id'  => $tenantId,
            'created_by' => $user->id,
        ]);

        return response()->json($analysis, 201);
    }

    // GET /data-analyses/{id}
    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $analysis = DataAnalysis::where('tenant_id', $tenantId)->findOrFail($id);

        return response()->json($analysis);
    }

    // PUT /data-analyses/{id}
    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $analysis = DataAnalysis::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'name'         => 'sometimes|required|string|max:255',
            'description'  => 'nullable|string',
            'source_type'  => 'sometimes|required|in:database,api,manipulation,analysis',
            'source_id'    => 'sometimes|required|uuid',
            'filters'      => 'nullable|array',
            'aggregations' => 'nullable|array',
            'group_by'     => 'nullable|array',
            'order_by'     => 'nullable|array',
            'is_active'    => 'boolean',
        ]);

        $analysis->update($validated);

        return response()->json($analysis);
    }

    // DELETE /data-analyses/{id}
    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $analysis = DataAnalysis::where('tenant_id', $tenantId)->findOrFail($id);
        $analysis->delete();

        return response()->json(['message' => 'Deleted']);
    }

    // POST /data-analyses/{id}/run
    public function run(Request $request, string $id)
    {
        $tenantId   = $request->input('_tenant_id');
        $analysis   = DataAnalysis::where('tenant_id', $tenantId)->findOrFail($id);
        $parameters = $request->input('parameters', []);

        $result = $this->resolver->resolve('analysis', $analysis->id, $parameters);

        return response()->json([
            'ok'      => $result['error'] === null,
            'error'   => $result['error'],
            'columns' => $result['columns'],
            'rows'    => array_slice($result['rows'], 0, 500),
            'total'   => count($result['rows']),
        ]);
    }
}

