<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function index()
    {
        $tenants = Tenant::withCount('users')->paginate(15);
        return response()->json($tenants);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'   => 'required|string|max:255',
            'slug'   => 'nullable|string|max:100|unique:tenants,slug|regex:/^[a-z0-9\-]+$/',
            'domain' => 'nullable|string|max:255|unique:tenants,domain',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $slug = $request->slug ?? Str::slug($request->name);

        // Ensure slug uniqueness
        $base = $slug;
        $i = 1;
        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $tenant = Tenant::create([
            'name'      => $request->name,
            'slug'      => $slug,
            'domain'    => $request->domain,
            'is_active' => $request->input('is_active', true),
            'metadata'  => $request->metadata,
        ]);

        return response()->json($tenant, 201);
    }

    public function show(string $id)
    {
        $tenant = Tenant::withCount('users')->findOrFail($id);
        return response()->json($tenant);
    }

    public function update(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'      => 'sometimes|required|string|max:255',
            'slug'      => 'sometimes|required|string|max:100|regex:/^[a-z0-9\-]+$/|unique:tenants,slug,' . $tenant->id,
            'domain'    => 'nullable|string|max:255|unique:tenants,domain,' . $tenant->id,
            'is_active' => 'sometimes|boolean',
            'metadata'  => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $tenant->fill($request->only(['name', 'slug', 'domain', 'is_active', 'metadata']));
        $tenant->save();

        return response()->json($tenant);
    }

    public function destroy(string $id)
    {
        $tenant = Tenant::findOrFail($id);

        // Prevent deleting tenant that still has active users
        if ($tenant->users()->where('is_active', true)->exists()) {
            return response()->json(['message' => 'Cannot delete a tenant with active users.'], 409);
        }

        $tenant->delete();

        return response()->json(['message' => 'Tenant deleted successfully.']);
    }
}
