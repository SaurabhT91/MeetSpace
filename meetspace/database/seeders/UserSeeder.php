<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->insert([[
            'name' => 'Demo Admin',
            'email' => 'admin@example.com',
            'contact_number' => '9800000000',
            'address' => 'this is the default address',
            'user_type' => 'admin',
            'password' => Hash::make('password'),
        ],[
            'name' => 'Demo Owner',
            'email' => 'owner@example.com',
            'contact_number' => '9800000000',
            'address' => 'this is the default address',
            'user_type' => 'owner',
            'password' => Hash::make('password'),        
        ],[
            'name' => 'Demo Consumer',
            'email' => 'consumer@example.com',
            'contact_number' => '9800000000',
            'address' => 'this is the default address',
            'user_type' => 'consumer',
            'password' => Hash::make('password'),        
        ]]);
    }
}
