<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin (jedan, fiksan mail radi lakšeg logovanja).
        User::factory()->admin()->create([
            'name' => 'Admin Portal',
            'email' => 'admin123@euprava.test',
            'password' => 'admin123',
            'jmbg' => '1111111111111',
        ]);

        // Glavni demo građanin sa fiksnim, čitljivim podacima za prijavu.
        // Ovo je JEDINO ručno definisano lično ime u seed-u; sva ostala imena
        // dolaze iz Faker-a (en_US locale -> američka imena).
        User::factory()->citizen()->create([
            'name' => 'Ksenija Cvjetan',
            'email' => 'ksenija@euprava.test',
            'password' => 'ksenija123',
            'jmbg' => '2222222222222',
        ]);

        // Officers (službenici) - američka imena iz Faker-a.
        User::factory()->count(3)->officer()->create();

        // Citizens (građani) - američka imena iz Faker-a.
        User::factory()->count(9)->citizen()->create();
    }
}
