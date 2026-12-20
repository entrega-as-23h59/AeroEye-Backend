<?php

namespace Database\Seeders;

use App\Models\Anomaly;
use App\Models\Enterprise;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ImageSeeder extends Seeder
{
    public function run(): void
    {
        $images = [
            'user' => 'demo/user.jpg',
            'enterprise' => 'demo/enterprise.jpg',
            'smoke' => 'anomalies/demo/smoke.jpg',
            'oil' => 'anomalies/demo/oil.jpg',
        ];

        foreach ($images as $name => $path) {
            Storage::disk('local')->put($path, file_get_contents(database_path("seeders/images/{$name}.jpg")));
        }

        User::withTrashed()->whereNull('photo_path')->toBase()->update(['photo_path' => $images['user']]);
        Enterprise::withTrashed()->whereNull('logo_path')->toBase()->update(['logo_path' => $images['enterprise']]);

        foreach (['smoke', 'oil'] as $type) {
            Anomaly::withTrashed()->where('type', $type)->whereNull('media_path')->toBase()->update(['media_path' => $images[$type]]);
        }
    }
}
