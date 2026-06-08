<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ModuleController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $modules = Module::where('tenant_id', $tenantId)->paginate(15);
        return response()->json($modules);
    }

    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:100|regex:/^[a-z0-9\-]+$/',
            'description' => 'nullable|string',
            'version'     => 'nullable|string|max:20',
            'is_active'   => 'nullable|boolean',
            'config'      => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $slug = $request->slug ?? Str::slug($request->name);

        if (Module::where('tenant_id', $tenantId)->where('slug', $slug)->exists()) {
            return response()->json(['message' => 'Module slug already exists for this tenant.'], 409);
        }

        $module = Module::create([
            'tenant_id'   => $tenantId,
            'name'        => $request->name,
            'slug'        => $slug,
            'description' => $request->description,
            'version'     => $request->input('version', '1.0.0'),
            'is_active'   => $request->input('is_active', true),
            'config'      => $request->config,
        ]);

        return response()->json($module, 201);
    }

    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $module = Module::where('tenant_id', $tenantId)->findOrFail($id);
        return response()->json($module);
    }

    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $module = Module::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'        => 'sometimes|required|string|max:255',
            'slug'        => 'sometimes|required|string|max:100|regex:/^[a-z0-9\-]+$/|unique:modules,slug,' . $module->id,
            'description' => 'nullable|string',
            'version'     => 'nullable|string|max:20',
            'is_active'   => 'sometimes|boolean',
            'config'      => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $module->fill($request->only(['name', 'slug', 'description', 'version', 'is_active', 'config']));
        $module->save();

        return response()->json($module);
    }

    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $module = Module::where('tenant_id', $tenantId)->findOrFail($id);
        $module->delete();

        return response()->json(['message' => 'Module deleted successfully.']);
    }

    public function toggle(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $module = Module::where('tenant_id', $tenantId)->findOrFail($id);
        $module->is_active = ! $module->is_active;
        $module->save();

        return response()->json(['is_active' => $module->is_active]);
    }
}
