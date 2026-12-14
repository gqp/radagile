<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::insert([
            [
                'name' => 'Free Plan',
                'description' => 'A free plan for testing purposes.',
                'price' => 0.00,
                'interval' => 'free',
                'max_organizations' => 0, // organizations a user can own
                'ai_monthly_limit' => 25, // AI uses per user per month
                'features' => json_encode(['ai-questions', 'ai-explain', 'ai-feedback', 'api-access']), // AI tools on this plan
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Monthly Plan',
                'description' => 'A monthly subscription plan.',
                'price' => 9.99,
                'interval' => 'monthly',
                'max_organizations' => 1,
                'ai_monthly_limit' => 200, // AI uses per user per month
                'features' => json_encode(['ai-questions', 'ai-explain', 'ai-feedback', 'api-access']), // AI tools on this plan
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Yearly Plan',
                'description' => 'A yearly subscription plan.',
                'price' => 99.99,
                'interval' => 'yearly',
                'max_organizations' => 1,
                'ai_monthly_limit' => 200, // AI uses per user per month
                'features' => json_encode(['ai-questions', 'ai-explain', 'ai-feedback', 'api-access']), // AI tools on this plan
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
