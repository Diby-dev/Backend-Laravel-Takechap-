<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        SuperAdmin::firstOrCreate(
            ['email' => 'dibyjeanyves02@gmail.com'],
            [
                'nom' => 'Dan',
                'prenom' => 'Diby',
                'mot_de_passe' => Hash::make('compte-principal'),
            ]
        );
    }
}
