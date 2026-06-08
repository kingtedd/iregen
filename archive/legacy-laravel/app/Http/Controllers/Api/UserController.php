<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $users = User::where('tenant_id', $tenantId)
            ->with('profile')
            ->paginate(15);

        return response()->json($users);
    }

    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');

        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|max:255',
            'password'   => 'required|string|min:8|confirmed',
            'full_name'  => 'nullable|string|max:255',
            'phone'      => 'nullable|string|max:20',
            'department' => 'nullable|string|max:100',
            'role_id'    => 'nullable|uuid|exists:roles,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check email uniqueness within tenant
        if (User::where('tenant_id', $tenantId)->where('email', $request->email)->exists()) {
            return response()->json(['message' => 'Email already exists for this tenant.'], 409);
        }

        $user = User::create([
            'tenant_id' => $tenantId,
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'is_active' => true,
        ]);

        UserProfile::create([
            'user_id'    => $user->id,
            'full_name'  => $request->full_name,
            'phone'      => $request->phone,
            'department' => $request->department,
            'role_id'    => $request->role_id,
        ]);

        return response()->json($user->load('profile'), 201);
    }

    public function show(Request $request, int $id)
    {
        $tenantId = $request->input('_tenant_id');

        $user = User::where('tenant_id', $tenantId)
            ->with('profile')
            ->findOrFail($id);

        return response()->json($user);
    }

    public function update(Request $request, int $id)
    {
        $tenantId = $request->input('_tenant_id');

        $user = User::where('tenant_id', $tenantId)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'       => 'sometimes|required|string|max:255',
            'email'      => 'sometimes|required|email|max:255',
            'password'   => 'sometimes|nullable|string|min:8|confirmed',
            'is_active'  => 'sometimes|boolean',
            'full_name'  => 'nullable|string|max:255',
            'phone'      => 'nullable|string|max:20',
            'department' => 'nullable|string|max:100',
            'role_id'    => 'nullable|uuid|exists:roles,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check email uniqueness if changing email
        if ($request->filled('email') && $request->email !== $user->email) {
            if (User::where('tenant_id', $tenantId)->where('email', $request->email)->exists()) {
                return response()->json(['message' => 'Email already exists for this tenant.'], 409);
            }
        }

        $user->fill($request->only(['name', 'email', 'is_active']));
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        // Update profile
        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            $request->only(['full_name', 'phone', 'department', 'role_id'])
        );

        return response()->json($user->load('profile'));
    }

    public function destroy(Request $request, int $id)
    {
        $tenantId = $request->input('_tenant_id');
        $authUser = $request->attributes->get('auth_user');

        // Prevent self-deletion
        if ($authUser->id === $id) {
            return response()->json(['message' => 'Cannot delete your own account.'], 403);
        }

        $user = User::where('tenant_id', $tenantId)->findOrFail($id);
        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }
}
