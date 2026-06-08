<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataManipulation;
use App\Services\DataTransformationService;
use App\Services\SourceResolverService;
use Illuminate\Http\Request;

class DataManipulationController extends Controller
{
    public function __construct(
        private DataTransformationService $transformer,
        private SourceResolverService $resolver,
    ) {}

    // GET /data-manipulations
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $query = DataManipulation::where('tenant_id', $tenantId)
            ->with('apiDefinition:id,name,endpoint,method')
            ->latest();

        if ($s = $request->query('search')) {
            $query->where('name', 'like', "%$s%");
        }

        return response()->json($query->paginate(20));
    }

    // POST /data-manipulations
    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'name'                        => 'required|string|max:255',
            'description'                 => 'nullable|string',
            'api_definition_id'           => 'nullable|uuid|exists:api_definitions,id',
            'transformation_rules'        => 'nullable|array',
            'transformation_rules.*.type' => 'required|string|in:rename,filter,cast,compute,exclude,limit,sort',
            'is_active'                   => 'boolean',
        ]);

        $manipulation = DataManipulation::create([
            ...$validated,
            'transformation_rules' => $request->input('transformation_rules', []),
            'tenant_id'  => $tenantId,
            'created_by' => $user->id,
        ]);

        return response()->json($manipulation->load('apiDefinition'), 201);
    }

    // GET /data-manipulations/{id}
    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $manipulation = DataManipulation::where('tenant_id', $tenantId)->findOrFail($id);

        return response()->json($manipulation->load('apiDefinition'));
    }

    // PUT /data-manipulations/{id}
    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $manipulation = DataManipulation::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'name'                        => 'sometimes|required|string|max:255',
            'description'                 => 'nullable|string',
            'api_definition_id'           => 'nullable|uuid|exists:api_definitions,id',
            'transformation_rules'        => 'nullable|array',
            'transformation_rules.*.type' => 'required_with:transformation_rules|string|in:rename,filter,cast,compute,exclude,limit,sort',
            'is_active'                   => 'boolean',
        ]);

        if ($request->has('transformation_rules')) {
            $validated['transformation_rules'] = $request->input('transformation_rules', []);
        }
        $manipulation->update($validated);

        return response()->json($manipulation->load('apiDefinition'));
    }

    // DELETE /data-manipulations/{id}
    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $manipulation = DataManipulation::where('tenant_id', $tenantId)->findOrFail($id);
        $manipulation->delete();

        return response()->json(['message' => 'Deleted']);
    }

    // POST /data-manipulations/{id}/preview
    public function preview(Request $request, string $id)
    {
        $tenantId     = $request->input('_tenant_id');
        $manipulation = DataManipulation::where('tenant_id', $tenantId)->findOrFail($id);
        $parameters   = $request->input('parameters', []);

        $result = $this->resolver->resolve('manipulation', $manipulation->id, $parameters);

        return response()->json([
            'ok'      => $result['error'] === null,
            'error'   => $result['error'],
            'columns' => $result['columns'],
            'rows'    => array_slice($result['rows'], 0, 100),
            'total'   => count($result['rows']),
        ]);
    }
}

