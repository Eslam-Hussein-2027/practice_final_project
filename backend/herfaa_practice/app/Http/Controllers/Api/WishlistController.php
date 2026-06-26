<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $providers = ProviderProfile::with(['user', 'category'])
            ->whereIn('id', $request->user()->wishlists()->pluck('provider_profile_id'))
            ->get();

        return $this->success(ProviderProfileResource::collection($providers));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['provider_profile_id' => ['required', 'exists:provider_profiles,id']]);

        $existed = Wishlist::where('customer_id', $request->user()->id)
            ->where('provider_profile_id', $data['provider_profile_id'])
            ->exists();

        Wishlist::firstOrCreate([
            'customer_id' => $request->user()->id,
            'provider_profile_id' => $data['provider_profile_id'],
        ]);

        return $this->success(null, $existed ? 'Already in wishlist.' : 'Added to wishlist.', $existed ? 200 : 201);
    }

    public function destroy(Request $request, ProviderProfile $provider)
    {
        Wishlist::where('customer_id', $request->user()->id)
            ->where('provider_profile_id', $provider->id)
            ->delete();

        return $this->success(null, 'Removed from wishlist.');
    }
}
