<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $mejlovi = config('raspored.admin_mejlovi');

        if (! $mejlovi) {
            $this->command?->warn('ADMIN_EMAILS nije podešen u .env — nijedan admin nalog nije napravljen.');
            return;
        }

        foreach ($mejlovi as $mejl) {
            $korisnik = User::firstOrCreate(
                ['email' => $mejl],
                ['name' => $mejl],
            );

            $korisnik->update(['uloga' => 'admin']);
        }
    }
}
