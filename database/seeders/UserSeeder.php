<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin
        User::create([
            'first_name' => 'Ali',
            'last_name' => 'Raza',
            'email' => 'admin@gmail.com',
            'phone' => '03001234567',
            'password' => Hash::make('12345678'),
            'role' => 'admin',
        ]);

        // Farmer
        User::create([
            'first_name' => 'Ramesh',
            'last_name' => 'Kumar',
            'email' => 'farmer@gmail.com',
            'phone' => '03011234567',
            'password' => Hash::make('12345678'),
            'role' => 'farmer',
        ]);

        // Buyer
        User::create([
            'first_name' => 'Gurpreet',
            'last_name' => 'Singh',
            'email' => 'buyer@gmail.com',
            'phone' => '03021234567',
            'password' => Hash::make('12345678'),
            'role' => 'buyer',
        ]);

        // Labourer
        User::create([
            'first_name' => 'Muhammad',
            'last_name' => 'Iqbal',
            'email' => 'labour@gmail.com',
            'phone' => '03031234567',
            'password' => Hash::make('12345678'),
            'role' => 'labourer',
        ]);

        // Machinery Provider
        User::create([
            'first_name' => 'Suresh',
            'last_name' => 'Patel',
            'email' => 'machinery@gmail.com',
            'phone' => '03041234567',
            'password' => Hash::make('12345678'),
            'role' => 'machinery_provider',
        ]);

        // Normal User
        User::create([
            'first_name' => 'Zain',
            'last_name' => 'Ali',
            'email' => 'user@gmail.com',
            'phone' => '03051234567',
            'password' => Hash::make('12345678'),
            'role' => 'user',
        ]);
    }
}
