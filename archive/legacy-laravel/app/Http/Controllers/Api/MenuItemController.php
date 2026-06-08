<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MenuItemController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        // Return tree structure: top-level items with nested children
        $items = MenuItem::where('tenant_id', $tenantId)
            ->whereNull('parent_id')
            ->with('children.children') // 3 levels deep
            ->orderBy('order')
            ->get();

        return response()->json($items);
    }

    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255',
            'route'         => 'nullable|string|max:255',
            'url'           => 'nullable|string|max:500',
            'icon'          => 'nullable|string|max:100',
            'order'         => 'nullable|integer|min:0',
            'is_visible'    => 'nullable|boolean',
            'parent_id'     => 'nullable|uuid|exists:menu_items,id',
            'permission_id' => 'nullable|uuid|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate parent belongs to same tenant
        if ($request->filled('parent_id')) {
            $parent = MenuItem::where('id', $request->parent_id)
                ->where('tenant_id', $tenantId)
                ->first();
            if (! $parent) {
                return response()->json(['message' => 'Parent menu item not found in this tenant.'], 404);
            }
        }

        $item = MenuItem::create([
            'tenant_id'     => $tenantId,
            'parent_id'     => $request->parent_id,
            'permission_id' => $request->permission_id,
            'name'          => $request->name,
            'route'         => $request->route,
            'url'           => $request->url,
            'icon'          => $request->icon,
            'order'         => $request->input('order', 0),
            'is_visible'    => $request->input('is_visible', true),
        ]);

        return response()->json($item->load('children'), 201);
    }

    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');

        $item = MenuItem::where('tenant_id', $tenantId)
            ->with('children', 'permission')
            ->findOrFail($id);

        return response()->json($item);
    }

    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $item = MenuItem::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'          => 'sometimes|required|string|max:255',
            'route'         => 'nullable|string|max:255',
            'url'           => 'nullable|string|max:500',
            'icon'          => 'nullable|string|max:100',
            'order'         => 'nullable|integer|min:0',
            'is_visible'    => 'nullable|boolean',
            'parent_id'     => 'nullable|uuid|exists:menu_items,id',
            'permission_id' => 'nullable|uuid|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Prevent circular references
        if ($request->filled('parent_id') && $request->parent_id === $id) {
            return response()->json(['message' => 'Menu item cannot be its own parent.'], 422);
        }

        $item->fill($request->only(['name', 'route', 'url', 'icon', 'order', 'is_visible', 'parent_id', 'permission_id']));
        $item->save();

        return response()->json($item->load('children'));
    }

    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $item = MenuItem::where('tenant_id', $tenantId)->findOrFail($id);
        $item->delete();

        return response()->json(['message' => 'Menu item deleted successfully.']);
    }

    public function reorder(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'items'         => 'required|array|min:1',
            'items.*.id'    => 'required|uuid|exists:menu_items,id',
            'items.*.order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        foreach ($request->items as $entry) {
            MenuItem::where('id', $entry['id'])
                ->where('tenant_id', $tenantId)
                ->update(['order' => $entry['order']]);
        }

        return response()->json(['message' => 'Menu order updated.']);
    }
}
