<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;

class AdminProviderController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $paginator = ProviderProfile::with(['user', 'category'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10);

        return $this->paginated($paginator, ProviderProfileResource::collection($paginator->items()));
    }

    public function approve(ProviderProfile $provider)
    {
        $provider->update(['status' => 'approved']);

        return $this->success(new ProviderProfileResource($provider->load(['user', 'category'])), 'Provider approved.');
    }

    public function reject(ProviderProfile $provider)
    {
        $provider->update(['status' => 'rejected']);

        return $this->success(new ProviderProfileResource($provider->load(['user', 'category'])), 'Provider rejected.');
    }
}
