<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ───────────────────────────────────────────────────────────────
        // Fiksni DEMO nalozi — po jedan za svaku ulogu, sa lako pamtljivim
        // podacima za prijavu. Omogućavaju prikaz cele aplikacije iz ugla
        // svake uloge (CITIZEN / OFFICER / ADMIN).
        // ───────────────────────────────────────────────────────────────

        // ADMIN demo nalog.
        User::factory()->admin()->create([
            'name' => 'Admin Portal',
            'email' => 'admin123@euprava.test',
            'password' => 'admin123',
            'jmbg' => '1111111111111',
        ]);

        // CITIZEN demo nalog — jedino ručno definisano lično ime u seed-u.
        User::factory()->citizen()->create([
            'name' => 'Ksenija Cvjetan',
            'email' => 'ksenija@euprava.test',
            'password' => 'ksenija123',
            'jmbg' => '2222222222222',
        ]);

        // OFFICER demo nalog — američko ime (Faker stil), ali fiksna prijava
        // da bi se mogla demonstrirati obrada zahteva iz ugla službenika.
        User::factory()->officer()->create([
            'name' => 'Michael Johnson',
            'email' => 'officer@euprava.test',
            'password' => 'officer123',
            'jmbg' => '3333333333333',
        ]);

        // ───────────────────────────────────────────────────────────────
        // Dodatni korisnici za obim podataka — američka imena iz Faker-a
        // (APP_FAKER_LOCALE=en_US).
        // ───────────────────────────────────────────────────────────────
        User::factory()->count(2)->officer()->create();
        User::factory()->count(8)->citizen()->create();
    }
}
