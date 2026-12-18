<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(), 'tenant_id' => fn ($a) => Room::findOrFail($a['room_id'])->tenant_id, 'guest' => fake()->name(), 'day' => today()->addDay()->toDateString(), 'start' => 10, 'end' => 12, 'total' => 160000,
        ];
    }
}
