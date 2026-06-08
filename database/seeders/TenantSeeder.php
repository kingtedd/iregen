<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::firstOrCreate(
            ['slug' => 'default'],
            [
                'name'      => 'Default Tenant',
                'domain'    => null,
                'is_active' => true,
                'metadata'  => null,
            ]
        );
    }
}
