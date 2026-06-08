<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $roles = Role::where('tenant_id', $tenantId)
            ->withCount('permissions')
            ->get();
        return response()->json($roles);
    }

    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'uuid|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (Role::where('tenant_id', $tenantId)->where('name', $request->name)->exists()) {
            return response()->json(['message' => 'Role name already exists for this tenant.'], 409);
        }

        $role = Role::create([
            'tenant_id'   => $tenantId,
            'name'        => $request->name,
            'description' => $request->description,
            'is_system'   => false,
        ]);

        if ($request->filled('permission_ids')) {
            $role->permissions()->sync($request->permission_ids);
        }

        return response()->json($role->load('permissions'), 201);
    }

    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $role = Role::where('tenant_id', $tenantId)
            ->with('permissions')
            ->findOrFail($id);
        return response()->json($role);
    }

    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $role = Role::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'             => 'sometimes|required|string|max:255',
            'description'      => 'nullable|string',
            'permission_ids'   => 'nullable|array',
            'permission_ids.*' => 'uuid|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check name uniqueness if changing
        if ($request->filled('name') && $request->name !== $role->name) {
            if (Role::where('tenant_id', $tenantId)->where('name', $request->name)->exists()) {
                return response()->json(['message' => 'Role name already exists for this tenant.'], 409);
            }
        }

        $role->fill($request->only(['name', 'description']));
        $role->save();

        if ($request->has('permission_ids')) {
            $role->permissions()->sync($request->permission_ids ?? []);
        }

        return response()->json($role->load('permissions'));
    }

    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $role = Role::where('tenant_id', $tenantId)->findOrFail($id);

        if ($role->is_system) {
            return response()->json(['message' => 'System roles cannot be deleted.'], 403);
        }

        $role->delete();
        return response()->json(['message' => 'Role deleted successfully.']);
    }
}
