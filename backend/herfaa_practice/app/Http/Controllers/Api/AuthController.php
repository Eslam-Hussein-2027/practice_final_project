<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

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
                    'status' => 'approved',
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

    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($field, $data['login'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => ['These credentials do not match our records.']]);
        }

        if ($user->status->value === 'suspended') {
            return $this->error('Your account has been suspended.', 403);
        }

        $user->load('providerProfile');
        $token = $user->createToken('spa')->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Logged in.');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logged out.');
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('providerProfile');

        return $this->success(['user' => new UserResource($user)]);
    }
}
