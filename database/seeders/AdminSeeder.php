<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        DB::transaction(function () {

            // 1. Create Admin Role
            $adminRole = Role::firstOrCreate(
                ['slug' => 'admin'],
                ['name' => 'Admin']
            );

            // 2. Create Admin User
            $admin = User::firstOrCreate(
                ['email' => 'admin@workpulse.com'],
                [
                    'name' => 'WorkPulse Admin',
                    'password' => Hash::make('Admin@123'),
                    'email_verified_at' => now(),
                ]
            );

            // 3. Assign Role and Activate User
            $admin->role()->associate($adminRole);
            $admin->is_active = true;
            $admin->save();

            // 4. Create or Update Admin Details
            $admin->userDetails()->updateOrCreate(
                ['user_id' => $admin->id],
                [
                    'code' => 'ADM001',
                    'dob' => null,
                    'mobile_number' => null,
                    'address' => null,
                ]
            );
        });
    }
}
