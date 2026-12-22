<?php

namespace Database\Seeders;

use App\Models\Redirect;
use Illuminate\Database\Seeder;

/** URLs viejas de Squarespace (docs/migration/production-inventory.md). Nunca pisa una existente. */
class RedirectSeeder extends Seeder
{
    public const REDIRECTS = [
        '/home' => '/',
        '/hoas-and-community-1' => '/hoas-and-community',
        '/terms-and-conditions' => '/terms-conditions',
        '/services' => '/lawn-service',
        '/cart' => '/',
    ];

    public function run(): void
    {
        foreach (self::REDIRECTS as $from => $to) {
            Redirect::query()->firstOrCreate(['from_path' => $from], ['to_path' => $to]);
        }
    }
}
