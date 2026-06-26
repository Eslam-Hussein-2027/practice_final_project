<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderSearchRequest;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use App\Services\ProviderSearchService;

class ProviderController extends Controller
{
    use ApiResponse;

    public function index(ProviderSearchRequest $request, ProviderSearchService $service)
    {
        $paginator = $service->search($request->validated());

        return $this->paginated($paginator, ProviderProfileResource::collection($paginator->items()));
    }

    public function show(ProviderProfile $provider)
    {
        abort_unless($provider->status->value === 'approved', 404);
        $provider->load(['user', 'category']);

        return $this->success(new ProviderProfileResource($provider));
    }
}
