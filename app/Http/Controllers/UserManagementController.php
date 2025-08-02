<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserManagementController extends Controller
{
    
    /**
     * Display a listing of users
     */
    public function index()
    {
        // Get all users except current admin
        $users = User::where('id', '!=', Auth::id())
                    ->orderBy('created_at', 'desc')
                    ->get();
        
        return view('users.index', compact('users'));
    }

    /**
     * Update user role
     */
    public function updateRole(Request $request, $id)
    {
        $request->validate([
            'role' => 'required|in:admin,guest'
        ]);

        $user = User::findOrFail($id);

        // Prevent changing own role
        if ($user->id === Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot change your own role'
            ], 403);
        }

        $oldRole = $user->role;
        $user->role = $request->role;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => "User role updated from {$oldRole} to {$request->role} successfully"
        ]);
    }

    /**
     * Remove user
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting own account
        if ($user->id === Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete your own account'
            ], 403);
        }

        $userName = $user->name;
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => "User {$userName} deleted successfully"
        ]);
    }
}
