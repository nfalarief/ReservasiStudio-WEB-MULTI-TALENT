<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $first;

    private Tenant $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->first = Tenant::whereName('Ruang Nada')->firstOrFail();
        $this->second = Tenant::whereName('Orbit Sound')->firstOrFail();
        $this->second->load('facilities');
    }

    private function loginAs(string $role): void
    {
        $this->actingAs(User::whereEmail($role.'@studiosync.test')->firstOrFail());
    }

    public function test_isolation(): void
    {
        $foreign = Booking::withoutGlobalScopes()->whereTenantId($this->second->id)->firstOrFail();
        $this->loginAs('owner1');
        $this->assertSame(2, Room::count());
        $this->assertFalse(auth()->user()->can('manage', $foreign));
        $this->post('/kelola/hapus-alat/'.$this->second->facilities->first()->id)->assertNotFound();
        $this->post('/reservasi/'.$foreign->id.'/batal')->assertNotFound();
        $this->get('/bukti/'.$foreign->id)->assertNotFound();
        $this->post('/admin/verifikasi/2')->assertForbidden();
        $this->loginAs('staff1');
        $this->post('/kelola/hapus-alat/1')->assertForbidden();
    }

    public function test_slots(): void
    {
        $this->loginAs('customer');
        $d = ['day' => today()->addDays(3)->toDateString(), 'start' => 11, 'end' => 14, 'total' => 1, 'tenant_id' => $this->second->id];
        $this->post('/pesan/'.$this->first->rooms->first()->id, $d)->assertRedirect('/panel');
        $this->assertDatabaseHas('bookings', ['day' => $d['day'], 'tenant_id' => $this->first->id, 'total' => 270000]);
        foreach ([[10, 12], [11, 14], [12, 13], [13, 15], [10, 16]] as [$s,$e]) {
            $this->post('/pesan/'.$this->first->rooms->first()->id, ['start' => $s, 'end' => $e] + $d)->assertSessionHasErrors('slot');
        }
        $this->post('/pesan/'.$this->first->rooms->first()->id, ['start' => 14, 'end' => 15] + $d)->assertRedirect('/panel');
        $this->post('/reservasi/'.Booking::latest('id')->first()->id.'/batal')->assertSessionHasNoErrors();
    }

    public function test_payment(): void
    {
        Storage::fake('local');
        $this->travelTo(today()->setTime(8, 0));
        $this->loginAs('customer');
        $this->post('/pesan/'.$this->first->rooms->first()->id, ['day' => today()->toDateString(), 'start' => 10, 'end' => 11])->assertRedirect('/panel');
        $id = Booking::max('id');
        $this->post("/reservasi/$id/lunas")->assertSessionHasErrors();
        $file = UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $this->post("/reservasi/$id/bukti", ['proof' => $file])->assertSessionHasNoErrors();
        $this->loginAs('staff1');
        $this->get("/bukti/$id")->assertOk();
        foreach (['lunas', 'masuk', 'keluar'] as $action) {
            $this->post("/reservasi/$id/$action")->assertSessionHasNoErrors();
        }
        $this->loginAs('customer');
        $this->post("/reservasi/$id/ulasan", ['rating' => 4, 'review' => 'Bagus'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', ['id' => $id, 'rating' => 4, 'status' => 'Selesai']);
    }

    public function test_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('Orbit Sound');
        $this->get('/?city=Jakarta&price=95000&facility=AC')->assertOk()->assertDontSee('Orbit Sound')->assertSee('Ruang Nada');
        foreach (['/masuk', '/daftar', '/studio/'.$this->first->id] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (['owner1' => ['profil', 'ruangan', 'alat', 'staf', 'laporan'], 'admin' => ['studio', 'pengguna'], 'staff2' => [], 'customer' => []] as $role => $tabs) {
            $this->loginAs($role);
            foreach (array_merge(['ringkasan', 'reservasi', 'notifikasi'], $tabs) as $tab) {
                $this->get('/panel?tab='.$tab)->assertOk();
            }
            if ($role === 'owner1') {
                $this->get('/laporan')->assertDownload('pendapatan.pdf');
                $this->get('/panel?tab=reservasi')->assertDontSee('Orbit Sound');
            } else {
                $this->get('/laporan')->assertForbidden();
            }
        }
    }

    public function test_registration_and_access(): void
    {
        $this->post('/akun/daftar', ['name' => 'Musisi', 'email' => 'test@local.test', 'password' => 'testing123', 'role' => 'admin'])->assertRedirect('/panel');
        $this->assertSame('customer', auth()->user()->role);
        $this->post('/keluar')->assertRedirect('/');
        $this->post('/akun/masuk', ['email' => 'owner1@studiosync.test', 'password' => 'password'])->assertRedirect('/panel');
        $this->post('/kelola/staf', ['name' => 'Staf', 'email' => 'staf@local.test', 'password' => 'testing123', 'tenant_id' => $this->second->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'staf@local.test', 'tenant_id' => $this->first->id, 'role' => 'staff']);
    }

    public function test_owner_verification_and_inventory(): void
    {
        $this->post('/akun/daftar', ['owner' => 1, 'name' => 'Dian', 'email' => 'dian@local.test', 'password' => 'testing123', 'studio' => 'Gema', 'city' => 'Bogor', 'address' => 'Jl. Baru'])->assertRedirect('/panel');
        $t = auth()->user()->tenant;
        $this->assertFalse((bool) $t->verified);
        $this->get('/studio/'.$t->id)->assertNotFound();
        $this->post('/kelola/ruang', ['price' => 50000, 'capacity' => 4, 'name' => 'Mix'])->assertRedirect()->assertSessionHasNoErrors();
        $r = $t->rooms()->firstOrFail();
        $this->post('/kelola/ruang/'.$r->id, ['price' => 70000, 'capacity' => 6, 'name' => 'Mix 2'])->assertSessionHasNoErrors();
        $this->assertEquals(70000, $r->refresh()->price);
        $this->post('/kelola/alat', ['name' => 'Bass', 'kind' => 'Alat musik'])->assertSessionHasNoErrors()->assertRedirect();
        $f = $t->facilities()->firstOrFail();
        $this->post('/kelola/hapus-alat/'.$f->id)->assertRedirect();
        $this->assertDatabaseMissing('facilities', ['id' => $f->id]);
        $this->post('/kelola/hapus-ruang/'.$r->id)->assertRedirect();
        $this->assertSoftDeleted($r);
        $this->loginAs('admin');
        $this->post('/admin/verifikasi/'.$t->id)->assertRedirect();
        $this->get('/studio/'.$t->id)->assertOk();
    }

    public function test_block_and_offline_booking(): void
    {
        $this->loginAs('owner1');
        $room = $this->first->rooms->first();
        $url = '/pesan/'.$room->id;
        $data = ['day' => today()->addDays(4)->toDateString(), 'start' => 9, 'end' => 11];
        $this->post($url, ['block' => 1] + $data)->assertRedirect('/panel');
        $b = Booking::whereStatus('Diblokir')->firstOrFail();
        $this->assertSame(0, $b->total);
        $this->loginAs('staff1');
        $this->post($url, ['guest' => 'Sinta'] + $data)->assertSessionHasErrors('slot');
        $this->post('/reservasi/'.$b->id.'/batal')->assertForbidden();
        $this->loginAs('owner1');
        $this->post('/reservasi/'.$b->id.'/batal')->assertRedirect();
        $this->loginAs('staff1');
        $this->post($url, ['guest' => 'Sinta'] + $data)->assertRedirect('/panel');
        $this->assertDatabaseHas('bookings', ['guest' => 'Sinta', 'user_id' => null, 'total' => $room->price * 2]);
    }

    public function test_rejected_proof_and_manual_refund(): void
    {
        Storage::fake('local');
        $this->loginAs('customer');
        $id = Booking::factory()->create(['room_id' => $this->first->rooms->first()->id, 'user_id' => auth()->id(), 'proof' => 'proofs/old.png', 'payment' => 'Ditinjau'])->id;
        $this->loginAs('owner1');
        $this->post("/reservasi/$id/tolak")->assertRedirect();
        $this->post("/reservasi/$id/lunas")->assertSessionHasErrors('slot');
        $this->loginAs('customer');
        $file = UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $this->post("/reservasi/$id/bukti", ['proof' => $file])->assertRedirect();
        $this->loginAs('owner1');
        foreach (['lunas', 'batal', 'kembali'] as $action) {
            $this->post("/reservasi/$id/$action")->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('bookings', ['id' => $id, 'payment' => 'Dikembalikan', 'status' => 'Batal']);
    }
}
