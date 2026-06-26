<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => $data['role'],
                'status' => 'active',
                'city' => $data['city'] ?? null,
                'email_verified_at' => now(),
            ]);

            if ($data['role'] === 'provider') {
                ProviderProfile::create([
                    'user_id' => $user->id,
                    'category_id' => $data['category_id'],
                    'city' => $data['city'] ?? null,
                    'headline' => $data['headline'] ?? null,
                    'status' => 'pending',
                ]);
            }

            return $user;
        });

        $user->load('providerProfile');
        $token = $user->createToken('spa')->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Registered successfully.', 201);
    }
}
