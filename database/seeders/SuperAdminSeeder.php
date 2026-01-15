<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Admin\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::create([
            'name' => 'Michael Oladimeji',
            'email' => 'mykeola08@gmail.com', 
            'password' => Hash::make('Yahweh09@'),
            'role' => 'super_admin',
            
        ]);
    }
}