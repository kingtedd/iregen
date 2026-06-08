<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function index()
    {
        // Permissions are global (not tenant-scoped)
        $permissions = Permission::orderBy('resource')->orderBy('name')->get();
        return response()->json($permissions);
    }

    public function show(string $id)
    {
        $permission = Permission::findOrFail($id);
        return response()->json($permission);
    }
}
