<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** @var array<string, string[]> */
    private array $transitions = [
        'pending' => ['accepted', 'rejected', 'cancelled'],
        'accepted' => ['cancelled'],
    ];

    public function transition(Booking $booking, string $to): Booking
    {
        $from = $booking->status->value;
        $allowed = $this->transitions[$from] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot change booking from {$from} to {$to}."],
            ]);
        }

        $booking->update(['status' => $to]);

        return $booking;
    }
}
