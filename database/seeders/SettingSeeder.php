<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the default store & inventory settings row if none exists.
     */
    public function run(): void
    {
        if (Setting::query()->count() === 0) {
            Setting::query()->create(Setting::defaultAttributes());
        }
    }
}
