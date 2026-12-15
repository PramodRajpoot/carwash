<?php

namespace Database\Seeders;

use App\Models\Franchisee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OutletManagerSeeder extends Seeder
{
    /**
     * Seed the default Outlet Manager role user.
     */
    public function run(): void
    {
        $franchisee = Franchisee::where('status', 'active')->orderBy('id')->first()
            ?? Franchisee::orderBy('id')->first();

        User::updateOrCreate(
            ['email' => 'outlet@carwash.com'],
            [
                'name'          => 'Outlet Manager',
                'phone'         => '9999999995',
                'password'      => Hash::make('password'),
                'role'          => 'outlet_manager',
                'franchisee_id' => $franchisee?->id,
                'status'        => 'active',
            ]
        );
    }
}

