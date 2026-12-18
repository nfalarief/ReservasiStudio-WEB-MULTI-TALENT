<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Data demo hanya untuk lingkungan lokal.');
        }
        User::factory()->create(['name' => 'Admin StudioSync', 'role' => 'admin', 'email' => 'admin@studiosync.test']);
        $c = User::factory()->create(['name' => 'Raka Putra', 'email' => 'customer@studiosync.test']);
        foreach ([
            ['Ruang Nada', 'Jakarta', 'Jl. Kemang Raya 21', 'Ruang latihan hangat dengan panel kayu dan drum akustik.', 'Yamaha Stage Custom', 'Parkir mobil'],
            ['Orbit Sound', 'Bandung', 'Jl. Dago 42', 'Studio kedap suara untuk latihan band dan rekaman live.', 'Fender Stratocaster', 'Rekaman live'],
            ['Laras Lab', 'Yogyakarta', 'Jl. Kaliurang 15', 'Ruang intim untuk eksplorasi akustik dan aransemen baru.', 'Roland RD-88', 'Ruang tunggu'],
        ] as $i => [$name,$city,$address,$description,$gear,$extra]) {
            $t = Tenant::create(compact('name', 'city', 'address', 'description') + ['verified' => true, 'opens' => 8 + $i]);
            foreach (['owner', 'staff'] as $role) {
                User::factory()->create(['name' => ucfirst($role).' '.$name, 'tenant_id' => $t->id, 'role' => $role, 'email' => $role.($i + 1).'@studiosync.test']);
            }
            foreach ([$gear, $extra, 'AC', 'Wi-Fi'] as $j => $item) {
                $t->facilities()->create(['name' => $item, 'kind' => $j ? 'Fasilitas' : 'Alat musik']);
            }
            foreach (['Studio A', 'Studio B'] as $j => $label) {
                $r = $t->rooms()->create(['name' => $label, 'price' => 90000 - 15000 * $i + 40000 * $j, 'capacity' => 5 + 3 * $j]);
                foreach ([2, 5, 8, 12] as $k => $days) {
                    Booking::factory()->create(['room_id' => $r->id, 'day' => today()->subDays($days)->toDateString(), 'user_id' => $k ? null : $c->id, 'guest' => $k ? fake()->name() : $c->name, 'status' => 'Selesai', 'payment' => 'Lunas', 'total' => 2 * $r->price, 'rating' => $k ? null : 5, 'review' => $k ? null : 'Suara jernih, alat terawat dan staf ramah.']);
                }
                Booking::factory()->create(['room_id' => $r->id, 'day' => today()->addDay()->toDateString(), 'start' => 14 + $j, 'end' => 16 + $j, 'total' => 2 * $r->price]);
            }
        }
    }
}
