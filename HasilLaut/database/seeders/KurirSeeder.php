<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KurirSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kurirSeedData = [
            ['username' => 'kurir_ahmad', 'name' => 'Ahmad Kurir', 'vehicle_number' => 'Z 4812 WA', 'phone_number' => '081398765432', 'status' => 'available'],
            ['username' => 'kurir_asep',  'name' => 'Asep Rahmat', 'vehicle_number' => 'Z 3310 WB', 'phone_number' => '081277889900', 'status' => 'available'],
            ['username' => 'kurir_dedi',  'name' => 'Dedi Kurniawan', 'vehicle_number' => 'Z 5109 WC', 'phone_number' => '081911223344', 'status' => 'offline'],
        ];

        foreach ($kurirSeedData as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['username']],
                ['name' => $data['name'], 'password' => Hash::make('password123'), 'role' => 'kurir']
            );

            KurirDetail::updateOrCreate(
                ['users_id_users' => $user->id_users],
                ['vehicle_number' => $data['vehicle_number'], 'phone_number' => $data['phone_number'], 'status' => $data['status']]
            );
        }
    }
}