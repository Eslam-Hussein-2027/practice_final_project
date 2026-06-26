<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;

class AdminUserController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $paginator = User::latest()->paginate(15);

        return $this->paginated($paginator, UserResource::collection($paginator->items()));
    }

    public function suspend(User $user)
    {
        $user->update(['status' => 'suspended']);

        return $this->success(new UserResource($user), 'User suspended.');
    }

    public function activate(User $user)
    {
        $user->update(['status' => 'active']);

        return $this->success(new UserResource($user), 'User activated.');
    }
}
