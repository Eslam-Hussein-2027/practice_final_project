<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    protected $fillable = ['customer_id', 'provider_profile_id'];

    public function providerProfile()
    {
        return $this->belongsTo(ProviderProfile::class);
    }
}
