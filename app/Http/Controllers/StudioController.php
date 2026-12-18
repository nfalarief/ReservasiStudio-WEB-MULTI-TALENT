<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudioRequest;
use App\Models\Booking;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\UpdateNotice;
use App\Services\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StudioController extends Controller
{
    public function home(Request $request)
    {
        $q = Tenant::where('verified', true)->with(['rooms', 'facilities'])->withMin('rooms', 'price');
        foreach (['city', 'name'] as $key) {
            if ($request->filled($key)) {
                $q->where($key, 'like', '%'.$request->string($key).'%');
            }
        }
        if ($request->filled('facility')) {
            $q->whereHas('facilities', fn ($f) => $f->where('name', 'like', '%'.$request->string('facility').'%'));
        }
        if ($request->integer('price')) {
            $q->whereHas('rooms', fn ($r) => $r->where('price', '<=', $request->integer('price')));
        }

        return view('home', ['studios' => $q->get()]);
    }

    public function detail(Request $request, int $id)
    {
        $t = Tenant::where('verified', true)->findOrFail($id);
        $day = $request->validate(['day' => 'nullable|date_format:Y-m-d|after_or_equal:today'])['day'] ?? today()->toDateString();
        $slots = [];
        foreach ($t->rooms as $room) {
            $slots[$room->id] = Booking::occupied($room, $day)->get(['start', 'end']);
        }
        $reviews = $t->bookings()->withoutGlobalScope('tenant')->whereNotNull('rating')->latest()->get(['rating', 'review']);

        return view('detail', compact('t', 'day', 'slots', 'reviews'));
    }

    public function account(StudioRequest $request, string $action)
    {
        $d = $request->validated();
        if ($action === 'masuk') {
            if (! Auth::attempt($d + ['active' => 1])) {
                return back()->withErrors(['email' => 'Email atau kata sandi salah, atau akun dinonaktifkan.']);
            }
        } else {
            $user = DB::transaction(function () use ($d) {
                $tenant = isset($d['studio']) ? Tenant::create(['name' => $d['studio'], 'address' => $d['address'], 'city' => $d['city']]) : null;
                $u = new User($d);
                $u->role = $tenant ? 'owner' : 'customer';
                $u->tenant_id = $tenant?->id;
                $u->save();

                return $u;
            });
            Auth::login($user->refresh());
        }
        $request->session()->regenerate();

        return redirect()->intended('/panel');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function paid(Request $request)
    {
        $d = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);

        return Booking::where('payment', 'Lunas')->when($d['from'] ?? null, fn ($q, $v) => $q->where('day', '>=', $v))->when($d['to'] ?? null, fn ($q, $v) => $q->where('day', '<=', $v))->with('room')->orderByDesc('day')->get();
    }

    public function panel(Request $request)
    {
        $u = $request->user();
        $t = $u->tenant;
        $admin = $u->role === 'admin';
        $tenants = $admin ? Tenant::all() : collect();
        $users = $admin ? User::all() : collect();
        $bookings = Booking::with(['tenant', 'room'])->orderByDesc('day')->orderBy('start')->get();
        $paid = $this->paid($request);

        return view('panel', compact('u', 't', 'admin', 'tenants', 'users', 'bookings', 'paid'));
    }

    public function report(Request $request)
    {
        return Pdf::loadView('report', ['paid' => $this->paid($request), 't' => $request->user()->tenant])->download('pendapatan.pdf');
    }

    public function read(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function book(StudioRequest $request, int $id, Reservation $service)
    {
        $service->create($request->user(), $id, $request->validated(), $request->boolean('block'));

        return redirect('/panel')->with('ok', 'Jadwal berhasil disimpan.');
    }

    public function change(StudioRequest $request, int $id, string $action, Reservation $service)
    {
        $service->change($id, $action, $request->validated());

        return back()->with('ok', 'Reservasi diperbarui.');
    }

    public function proof(int $id)
    {
        $b = Booking::findOrFail($id);
        Gate::authorize('view', $b);
        abort_unless($b->proof, 404);

        return Storage::disk('local')->response($b->proof);
    }

    public function manage(StudioRequest $request, string $action, ?int $id = null)
    {
        $t = $request->user()->tenant;
        $d = $request->validated();
        switch ($action) {
            case 'profil':$d['name'] = $d['studio'];
                unset($d['studio']);
                $t->update($d);
                break;
            case 'ruang':case 'alat':
                $relation = $action === 'ruang' ? $t->rooms() : $t->facilities();
                $id ? $relation->findOrFail($id)->update($d) : $relation->create($d);
                break;
            case 'hapus-alat':$t->facilities()->findOrFail($id)->delete();
                break;
            case 'hapus-ruang':DB::transaction(function () use ($t, $id) {
                $r = $t->rooms()->lockForUpdate()->findOrFail($id);
                if ($r->bookings()->whereNotIn('status', ['Batal', 'Selesai'])->exists()) {
                    throw ValidationException::withMessages(['room' => 'Selesaikan atau batalkan jadwal aktif dahulu.']);
                }
                $r->delete();
            });
                break;
            case 'staf':$staff = new User($d);
                $staff->role = 'staff';
                $t->team()->save($staff);
                break;
            case 'akses-staf':$staff = $t->team()->where('role', 'staff')->findOrFail($id);
                $staff->active = ! $staff->active;
                $staff->save();
                break;
        }

        return back()->with('ok', 'Perubahan disimpan.');
    }

    public function admin(string $action, int $id)
    {
        if ($action === 'verifikasi') {
            $t = Tenant::findOrFail($id);
            $t->update(['verified' => ! $t->verified]);
            foreach ($t->team as $u) {
                $u->notify(new UpdateNotice($t->verified ? 'Studio terverifikasi' : 'Publikasi studio ditangguhkan'));
            }
        } else {
            $u = User::where('role', '!=', 'admin')->findOrFail($id);
            $u->active = ! $u->active;
            $u->save();
        }

        return back()->with('ok', 'Status diperbarui.');
    }
}
