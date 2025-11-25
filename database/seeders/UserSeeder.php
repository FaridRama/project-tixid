<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
        User::create([
            'name' => 'Muhammad Farid Ramadhan',
            'email' => 'muhammadfaridramadhan@smkwikrama.sch.id',
            'role' => 'admin',
            'password' => Hash::make('12410519')
        ]);
        User::create([
            'name' => 'Muhammad Farid Ramadhan',
            'email' => 'muhammadfaridramadhan26@gmail.com',
            'role' => 'staff',
            'password' => Hash::make('123456')
        ]);
    }
}
