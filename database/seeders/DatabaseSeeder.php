<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            ['name' => 'Kingsman PREMIERE', 'slug' => 'premiere', 'address' => 'Jl. Pemuda No. 19, Besusu Tengah, Palu', 'sort' => 1, 'booking_enabled' => true],
            ['name' => 'Kingsman Boyaoge', 'slug' => 'boyaoge', 'address' => 'Jl. Pue Bongo No. 24, Boyaoge, Palu', 'sort' => 2],
            ['name' => 'Kingsman Ngurah Rai', 'slug' => 'ngurah-rai', 'address' => 'Jl. I Gusti Ngurah Rai (samping SPBU), Palu', 'sort' => 3],
        ];
        // Nama kapster CONTOH — ganti dari menu Kapster.
        $names = [['Rian', 'Dimas', 'Fajar', 'Andi'], ['Bayu', 'Eko', 'Gilang'], ['Hadi', 'Ilham', 'Joko']];

        foreach ($branches as $i => $b) {
            $branch = Branch::updateOrCreate(['slug' => $b['slug']], $b);
            foreach ($names[$i] as $s => $n) {
                Barber::firstOrCreate(['branch_id' => $branch->id, 'name' => $n], ['sort' => $s]);
            }
        }

        // Harga CONTOH (dari price list lama) — ubah dari menu Layanan & Harga.
        $services = [
            ['Gunting + Stylist', 'Potong rambut + styling', 45000, false, 40],
            ['Gunting + Full Service', 'Potong, cuci, pijat, styling', 55000, false, 50],
            ['Shaving', 'Cukur jenggot & kumis', 20000, false, 20],
            ['Hair Tattoo', 'Motif garis di rambut', 20000, true, 20],
            ['Hair Colouring', 'Pewarnaan rambut', 50000, true, 60],
        ];
        foreach ($services as $i => [$name, $desc, $price, $from, $dur]) {
            Service::updateOrCreate(['name' => $name], [
                'description' => $desc, 'price' => $price, 'price_is_from' => $from, 'duration_minutes' => $dur, 'sort' => $i,
            ]);
        }

        $email = env('ADMIN_EMAIL', 'admin@kingsman.local');
        if (! User::where('email', $email)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(12, symbols: false);
            User::create(['name' => 'Pemilik', 'email' => $email, 'password' => $password, 'role' => 'owner']);
            $this->command?->warn("Akun pemilik: {$email} / {$password}  (segera ganti kata sandi dari menu Pengguna)");
        }
    }
}
