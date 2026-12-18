<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city');
            $t->string('address');
            $t->text('description')->nullable();
            $t->boolean('verified')->default(false);
            $t->unsignedTinyInteger('opens')->default(9);
            $t->unsignedTinyInteger('closes')->default(22);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('tenant_id')->nullable()->constrained();
            $t->string('role')->default('customer');
            $t->boolean('active')->default(true);
        });
        foreach (['rooms', 'facilities'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('tenant_id')->constrained();
                $t->string('name');
                if ($table === 'rooms') {
                    $t->unsignedInteger('price');
                    $t->unsignedInteger('capacity');
                    $t->softDeletes();
                    $t->unique(['tenant_id', 'id']);
                } else {
                    $t->string('kind');
                }
                $t->timestamps();
            });
        }
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('room_id');
            $t->foreign(['tenant_id', 'room_id'])->references(['tenant_id', 'id'])->on('rooms');
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('guest');
            $t->date('day');
            $t->unsignedTinyInteger('start');
            $t->unsignedTinyInteger('end');
            $t->unsignedInteger('total');
            $t->string('status')->default('Menunggu');
            $t->string('payment')->default('Belum bayar');
            $t->string('proof')->nullable();
            $t->unsignedTinyInteger('rating')->nullable();
            $t->text('review')->nullable();
            $t->timestamps();
            $t->index(['room_id', 'day', 'start', 'end']);
        });
    }

    public function down(): void
    {
        foreach (['bookings', 'facilities', 'rooms'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('tenant_id');
            $t->dropColumn(['role', 'active']);
        });
        Schema::dropIfExists('tenants');
    }
};
