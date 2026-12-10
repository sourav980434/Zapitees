<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Modules\ModuleManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ModuleConfigSeeder extends Seeder
{
    public function run(): void
    {
        $modules = app(ModuleManager::class);
        $modules->syncDefaults();

        $defaultSettings = [
            'theme.primary_container' => ['group' => 'theme', 'value' => '#000000'],
            'theme.brand_maroon' => ['group' => 'theme', 'value' => '#840000'],
            'theme.brand_crimson' => ['group' => 'theme', 'value' => '#BD0000'],
            'theme.accent_red' => ['group' => 'theme', 'value' => '#FF0000'],
            'theme.primary_hover' => ['group' => 'theme', 'value' => '#840000'],
            'theme.canvas' => ['group' => 'theme', 'value' => '#FFFFFF'],
            'theme.surface_low' => ['group' => 'theme', 'value' => '#F5F5F5'],
            'theme.dark_studio' => ['group' => 'theme', 'value' => '#080808'],
            'theme.footer_bg' => ['group' => 'theme', 'value' => '#000000'],
            'theme.gold_accent' => ['group' => 'theme', 'value' => '#FF0000'],
            'theme.error_color' => ['group' => 'theme', 'value' => '#BD0000'],
            'theme.success_color' => ['group' => 'theme', 'value' => '#15803D'],
            'theme.lookbook_bg' => ['group' => 'theme', 'value' => '#F3F1F1'],
            'theme.font_heading' => ['group' => 'theme', 'value' => 'Outfit'],
            'theme.font_script' => ['group' => 'theme', 'value' => 'Satisfy'],
            'theme.font_body' => ['group' => 'theme', 'value' => 'Inter'],
            'brand.name' => ['group' => 'brand', 'value' => 'ZAPITEES'],
            'brand.tagline' => ['group' => 'brand', 'value' => 'TELL YOUR STORY'],
            'brand.logo_light' => ['group' => 'brand', 'value' => 'media/brand/zapitees-logo-light.webp'],
            'brand.logo_dark' => ['group' => 'brand', 'value' => 'media/brand/zapitees-logo-dark.webp'],
            'brand.email' => ['group' => 'brand', 'value' => 'helpdesk@zapitees.com'],
            'brand.phone' => ['group' => 'brand', 'value' => '+91 98043 49061'],
            'brand.address' => ['group' => 'brand', 'value' => 'Narayan Apartment, Santoshpur, Bidhannagar, Kolkata'],
            'brand.instagram' => ['group' => 'brand', 'value' => 'https://www.instagram.com/zapitees/'],
            'brand.facebook' => ['group' => 'brand', 'value' => 'https://www.facebook.com/zapitees'],
            'policy.shipping_summary' => ['group' => 'policy', 'value' => 'Free pan-India shipping. Dispatched within 72 hours; delivery in 5-7 business days. Report damaged or missing items within 72 hours with an unboxing video.'],
            'policy.return_summary' => ['group' => 'policy', 'value' => '7-day return or exchange on unused, unwashed items with tags intact. First size exchange is free; refunds carry a Rs. 100 per-item reverse pickup fee. No returns on sale or clearance items.'],
        ];

        foreach ($defaultSettings as $key => $meta) {
            if ($modules->getSetting($key) === null) {
                $modules->setSetting($key, $meta['value'], $meta['group']);
            }
        }

        User::query()->updateOrCreate(
            ['email' => 'admin@zapitees.com'],
            [
                'name' => 'Zapitees Admin',
                'is_admin' => true,
                'password' => Hash::make('Zapitees@2026!'),
            ]
        );
    }
}
