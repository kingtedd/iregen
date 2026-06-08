<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TableView;
use App\Services\SourceResolverService;
use Illuminate\Http\Request;

class TableViewController extends Controller
{
    public function __construct(private SourceResolverService $resolver) {}

    // GET /table-views
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $query = TableView::where('tenant_id', $tenantId)->latest();

        if ($s = $request->query('search')) {
            $query->where('name', 'like', "%$s%");
        }

        return response()->json($query->paginate(20));
    }

    // POST /table-views
    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'description'     => 'nullable|string',
            'source_type'     => 'required|in:database,api,manipulation,analysis',
            'source_id'       => 'required|uuid',
            'columns'         => 'nullable|array',
            'styling'         => 'nullable|array',
            'default_filters' => 'nullable|array',
        ]);

        $view = TableView::create([
            ...$validated,
            'tenant_id'  => $tenantId,
            'created_by' => $user->id,
        ]);

        return response()->json($view, 201);
    }

    // GET /table-views/{id}
    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $view = TableView::where('tenant_id', $tenantId)->findOrFail($id);

        return response()->json($view);
    }

    // PUT /table-views/{id}
    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $view = TableView::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'name'            => 'sometimes|required|string|max:255',
            'description'     => 'nullable|string',
            'source_type'     => 'sometimes|required|in:database,api,manipulation,analysis',
            'source_id'       => 'sometimes|required|uuid',
            'columns'         => 'nullable|array',
            'styling'         => 'nullable|array',
            'default_filters' => 'nullable|array',
        ]);

        $view->update($validated);

        return response()->json($view);
    }

    // DELETE /table-views/{id}
    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $view = TableView::where('tenant_id', $tenantId)->findOrFail($id);
        $view->delete();

        return response()->json(['message' => 'Deleted']);
    }

    // POST /table-views/{id}/data
    public function data(Request $request, string $id)
    {
        $tenantId   = $request->input('_tenant_id');
        $view       = TableView::where('tenant_id', $tenantId)->findOrFail($id);
        $parameters = $request->input('parameters', []);

        // Merge default_filters as runtime context if caller didn't override them
        $filters = $request->input('filters', $view->default_filters ?? []);

        $result = $this->resolver->resolve($view->source_type, $view->source_id, $parameters);

        if ($result['error']) {
            return response()->json(['ok' => false, 'error' => $result['error']], 422);
        }

        $rows    = $result['rows'];
        $columns = $view->columns ?? array_map(
            fn ($k) => ['key' => $k, 'label' => ucwords(str_replace('_', ' ', $k))],
            $result['columns']
        );

        return response()->json([
            'ok'      => true,
            'columns' => $columns,
            'rows'    => $rows,
            'total'   => count($rows),
            'styling' => $view->styling ?? [],
        ]);
    }
}

