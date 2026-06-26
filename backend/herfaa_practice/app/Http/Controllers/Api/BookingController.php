<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    use ApiResponse;

    public function __construct(private BookingService $bookings) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Booking::with(['customer', 'providerProfile.user'])->latest();

        if ($user->role->value === 'provider') {
            $query->whereHas('providerProfile', fn ($q) => $q->where('user_id', $user->id));
        } else {
            $query->where('customer_id', $user->id);
        }

        return $this->success(BookingResource::collection($query->get()));
    }

    public function store(StoreBookingRequest $request)
    {
        $booking = Booking::create([
            'customer_id' => $request->user()->id,
            'provider_profile_id' => $request->validated('provider_profile_id'),
            'service_description' => $request->validated('service_description'),
            'preferred_date' => $request->validated('preferred_date'),
            'status' => 'pending',
        ]);

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking requested.', 201);
    }

    public function accept(Booking $booking)
    {
        $this->authorize('manageAsProvider', $booking);
        $this->bookings->transition($booking, 'accepted');

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking accepted.');
    }

    public function reject(Booking $booking)
    {
        $this->authorize('manageAsProvider', $booking);
        $this->bookings->transition($booking, 'rejected');

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking rejected.');
    }

    public function cancel(Booking $booking)
    {
        $this->authorize('cancel', $booking);
        $this->bookings->transition($booking, 'cancelled');

        return $this->success(new BookingResource($booking->load(['customer', 'providerProfile.user'])), 'Booking cancelled.');
    }
}
