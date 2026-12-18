<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Notifications\UpdateNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class Reservation
{
    private function ensure(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['slot' => $message]);
        }
    }

    public function create(User $u, int $id, array $data, bool $block = false): Booking
    {
        abort_if($block && $u->role !== 'owner', 403);

        return DB::transaction(function () use ($u, $id, $data, $block) {
            $r = Room::lockForUpdate()->findOrFail($id);
            $t = $r->tenant()->sharedLock()->firstOrFail();
            abort_unless($t->verified && (! $u->operator() || $u->tenant_id === $t->id), 403);
            ['day' => $day,'start' => $start,'end' => $end] = $data;
            $this->ensure($start >= $t->opens && $end <= $t->closes && $end > $start && now()->parse($day)->setTime($start, 0)->isFuture(), 'Pilih waktu mendatang dalam jam operasional.');
            $this->ensure(! Booking::occupied($r, $day)->where('start', '<', $end)->where('end', '>', $start)->lockForUpdate()->first(), 'Jadwal sudah terisi. Pilih jam lain.');
            $b = Booking::create(compact('day', 'start', 'end') + ['tenant_id' => $t->id, 'room_id' => $id, 'user_id' => $u->operator() ? null : $u->id, 'guest' => $block ? 'Jadwal ditutup' : ($u->operator() ? $data['guest'] : $u->name), 'total' => $block ? 0 : ($end - $start) * $r->price, 'status' => $block ? 'Diblokir' : 'Menunggu', 'payment' => $block ? '—' : 'Belum bayar']);
            $this->notify($b, 'Jadwal baru');

            return $b;
        }, 3);
    }

    private function notify(Booking $b, string $event): void
    {
        $notice = new UpdateNotice("#$b->id · $event · $b->day");
        foreach ($b->tenant->team()->where('active', true)->get() as $member) {
            $member->notify($notice);
        }
        $b->user?->notify($notice);
    }

    public function change(int $id, string $action, array $data): void
    {
        DB::transaction(function () use ($id, $action, $data) {
            $b = Booking::lockForUpdate()->findOrFail($id);
            $customer = auth()->user()->role === 'customer';
            Gate::authorize($customer ? 'own' : 'manage', $b);
            $allowed = match ($action) {
                'bukti' => $customer && $b->status === 'Menunggu',
                'tolak' => ! $customer && $b->status === 'Menunggu' && $b->payment === 'Ditinjau',
                'kembali' => ! $customer && $b->payment === 'Perlu pengembalian',
                'lunas' => ! $customer && $b->status === 'Menunggu' && (! $b->user_id || ($b->proof && $b->payment === 'Ditinjau')),
                'masuk' => ! $customer && $b->status === 'Dikonfirmasi' && $b->day === today()->toDateString(),
                'keluar' => ! $customer && $b->status === 'Sedang berlangsung',
                'batal' => in_array($b->status, ['Menunggu', 'Diblokir']) || (! $customer && $b->status === 'Dikonfirmasi'),
                'ulasan' => $customer && $b->status === 'Selesai' && ! $b->rating,
                default => false
            };
            $this->ensure($allowed, 'Tindakan tidak tersedia untuk status ini.');
            $changes = match ($action) {
                'bukti' => ['proof' => $data['proof']->store('proofs', 'local'), 'payment' => 'Ditinjau'],
                'tolak' => ['payment' => 'Bukti ditolak'],
                'kembali' => ['payment' => 'Dikembalikan'],
                'lunas' => ['payment' => 'Lunas', 'status' => 'Dikonfirmasi'],
                'masuk' => ['status' => 'Sedang berlangsung'],
                'keluar' => ['status' => 'Selesai'],
                'batal' => ['status' => 'Batal', 'payment' => $b->payment === 'Lunas' ? 'Perlu pengembalian' : 'Dibatalkan'],
                'ulasan' => $data
            };
            if ($action === 'bukti') {
                $this->ensure((bool) $changes['proof'], 'Bukti gagal disimpan. Silakan ulangi.');
                if ($previous = $b->proof) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
                }
            }
            $b->update($changes);
            $this->notify($b, $action === 'ulasan' ? 'Ulasan baru' : $b->status.' · '.$b->payment);
        });
    }
}
