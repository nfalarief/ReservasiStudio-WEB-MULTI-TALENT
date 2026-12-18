<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Reservation;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'studiosync_test' || DB::connection()->getDriverName() !== 'mysql') {
    throw new RuntimeException('Gunakan MySQL studiosync_test.');
}
if (isset($argv[1])) {
    Auth::login(User::whereRole('customer')->firstOrFail());
    echo "siap\n";
    flush();
    fgets(STDIN);
    try {
        app(Reservation::class)->create(Auth::user(), (int) $argv[1], ['day' => today()->addDays(30)->toDateString(), 'start' => 12, 'end' => 14]);
        echo 'sukses';
    } catch (ValidationException $e) {
        if (! str_contains($e->getMessage(), 'terisi')) {
            throw $e;
        }echo 'bentrok';
    }
    exit;
}
$room = Room::factory()->create(['tenant_id' => Tenant::whereVerified(true)->firstOrFail()->id]);
$processes = [];
$inputs = [];
foreach ([0, 1] as $i) {
    $p = new Process([PHP_BINARY, __FILE__, $room->id]);
    $p->setInput($inputs[$i] = new InputStream);
    $p->start();
    $processes[] = $p;
}
foreach ($processes as $p) {
    $p->waitUntil(fn ($type, $buffer) => str_contains($buffer, 'siap'));
}
foreach ($inputs as $input) {
    $input->write("jalan\n");
    $input->close();
}
do {
    foreach ($processes as $p) {
        $p->isRunning();
    }usleep(10000);
} while ($processes[0]->isRunning() || $processes[1]->isRunning());
foreach ($processes as $p) {
    if (! $p->isSuccessful()) {
        throw new RuntimeException($p->getErrorOutput().$p->getOutput());
    }$results[] = trim(substr($p->getOutput(), 5));
}
sort($results);
if ($results !== ['bentrok', 'sukses'] || Booking::withoutGlobalScopes()->whereRoomId($room->id)->count() !== 1) {
    throw new RuntimeException(json_encode($results));
}
echo "Lulus: dua proses, satu reservasi, satu konflik.\n";
