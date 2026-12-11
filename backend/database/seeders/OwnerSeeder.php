<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
                ['phone' => '0900000000'],
                [
                    'first_name' => 'Library',
                    'last_name'  => 'Owner',
                    'password'   => 'owner123',
                    'role'       => 'owner',
                ]
        );
    }
}