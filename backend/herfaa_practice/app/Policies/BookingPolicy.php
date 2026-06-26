<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id
            || $booking->providerProfile?->user_id === $user->id;
    }

    public function manageAsProvider(User $user, Booking $booking): bool
    {
        return $booking->providerProfile?->user_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id;
    }
}
