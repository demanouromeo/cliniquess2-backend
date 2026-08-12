<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->where('is_active', true)->with('roles');

        if ($role = $request->query('role')) {
            $query->role($role);
        }

        return $query->orderBy('name')->get()->map(fn ($user) => [
            'id' => $user->id,
            'name' => $user->name,
            'roles' => $user->getRoleNames(),
        ]);
    }
}
