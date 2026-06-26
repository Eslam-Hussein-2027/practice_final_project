<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@herfaa.ly', 'phone' => '0900000001', 'password' => Hash::make('password'), 'role' => 'admin', 'status' => 'active', 'city' => 'Tripoli', 'email_verified_at' => now()]);
        User::create(['name' => 'Ali', 'email' => 'ali@herfaa.ly', 'phone' => '0900000002', 'password' => Hash::make('password'), 'role' => 'customer', 'status' => 'active', 'city' => 'Tripoli', 'email_verified_at' => now()]);

        $names = ['Plumbing', 'Electrical', 'Carpentry', 'Painting', 'AC Repair'];
        $categories = collect($names)->map(fn ($n) => Category::create(['name' => $n, 'slug' => strtolower(str_replace(' ', '-', $n))]));

        foreach (range(1, 8) as $i) {
            $cat = $categories->random();
            $u = User::create(['name' => "Provider {$i}", 'email' => "provider{$i}@herfaa.ly", 'phone' => '09100000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'password' => Hash::make('password'), 'role' => 'provider', 'status' => 'active', 'city' => ['Tripoli', 'Benghazi', 'Misrata'][$i % 3], 'email_verified_at' => now()]);
            ProviderProfile::create(['user_id' => $u->id, 'category_id' => $cat->id, 'city' => $u->city, 'headline' => "{$cat->name} specialist", 'bio' => 'Experienced professional.', 'status' => 'approved', 'rating_avg' => round(3.5 + ($i % 3) * 0.5, 2), 'rating_count' => 5 + $i]);
        }

        $pending = User::create(['name' => 'Pending Pro', 'email' => 'pending@herfaa.ly', 'phone' => '0911111199', 'password' => Hash::make('password'), 'role' => 'provider', 'status' => 'active', 'city' => 'Tripoli', 'email_verified_at' => now()]);
        ProviderProfile::create(['user_id' => $pending->id, 'category_id' => $categories->first()->id, 'city' => 'Tripoli', 'headline' => 'Awaiting approval', 'status' => 'pending', 'rating_avg' => 0, 'rating_count' => 0]);
    }
}
