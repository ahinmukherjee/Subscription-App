<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Deactivate old incorrect plans that no longer match the product spec.
        Plan::where('name', 'Pro')->update(['is_active' => false]);
        Plan::where('name', 'Annual')->update(['is_active' => false]);

        $plans = [
            [
                'name'          => 'Basic',
                'description'   => 'Essential features for individual users.',
                'price'         => 99.00,
                'duration_days' => 30,
                'features'      => ['Access to core features', 'Email support', '1 device'],
                'is_active'     => true,
            ],
            [
                'name'          => 'Standard',
                'description'   => 'More value for regular users — 3 months.',
                'price'         => 249.00,
                'duration_days' => 90,
                'features'      => ['All Basic features', 'Priority email support', '3 devices'],
                'is_active'     => true,
            ],
            [
                'name'          => 'Premium',
                'description'   => 'Best value — full year of uninterrupted access.',
                'price'         => 899.00,
                'duration_days' => 365,
                'features'      => ['All Standard features', '24/7 priority support', 'Unlimited devices', 'Early access to new features'],
                'is_active'     => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['name' => $plan['name']], $plan);
        }
    }
}
