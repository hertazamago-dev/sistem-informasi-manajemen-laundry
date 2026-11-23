<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'wahyudi@gmail.com'], [
            'name' => 'Wahyudi Sinaga',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
            'no_telepon' => '082273199926',
        ]);
        User::updateOrCreate(['email' => 'herta@gmail.com'], [
            'name' => 'Herta Zamago',
            'password' => 'password',
            'role' => Role::Petugas,
            'is_active' => true,
            'no_telepon' => '082235862808',
        ]);
        User::updateOrCreate(['email' => 'arif@gmail.com'], [
            'name' => 'Arif Vedri Nugroho',
            'password' => 'password',
            'role' => Role::Petugas,
            'is_active' => true,
            'no_telepon' => '085711709003',
        ]);
    }
}
