<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = ['customer_id', 'provider_profile_id', 'service_description', 'preferred_date', 'status'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'preferred_date' => 'date'];
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function providerProfile()
    {
        return $this->belongsTo(ProviderProfile::class);
    }
}
