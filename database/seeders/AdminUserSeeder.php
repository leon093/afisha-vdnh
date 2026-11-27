<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Orchid\Platform\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Role::updateOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Администратор',
                'permissions' => [
                    'platform.index' => true,
                    'platform.afisha.events' => true,
                    'platform.afisha.categories' => true,
                    'platform.systems.users' => true,
                    'platform.systems.roles' => true,
                ],
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@afisha.local')],
            [
                'name' => env('ADMIN_NAME', 'Администратор'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
            ]
        );

        $admin->replaceRoles([$role->id]);
        $admin->forceFill(['permissions' => $role->permissions])->save();
    }
}
