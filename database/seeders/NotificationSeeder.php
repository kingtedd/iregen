<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'default')->first();
        if (!$tenant) return;

        $users = User::where('tenant_id', $tenant->id)->take(2)->get();

        foreach ($users as $user) {
            Notification::create([
                'tenant_id'    => $tenant->id,
                'user_id'      => $user->id,
                'type'         => 'in_app',
                'title'        => 'Welcome!',
                'message'      => 'Your account has been created successfully.',
                'sent_at'      => now(),
            ]);

            Notification::create([
                'tenant_id'    => $tenant->id,
                'user_id'      => $user->id,
                'type'         => 'in_app',
                'title'        => 'Report Ready',
                'message'      => 'Your monthly sales report is ready for download.',
                'data'         => ['report_id' => '550e8400-e29b-41d4-a716-446655440000'],
                'sent_at'      => now(),
                'read_at'      => now()->subMinutes(5),
            ]);

            Notification::create([
                'tenant_id'    => $tenant->id,
                'user_id'      => $user->id,
                'type'         => 'both',
                'title'        => 'System Update',
                'message'      => 'iRegen has been updated to version 3.1.0',
                'sent_at'      => now(),
            ]);
        }

        echo "✓ Notifications seeded\n";
    }
}
