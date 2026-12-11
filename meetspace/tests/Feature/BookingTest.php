<?php

namespace Tests\Feature;

use App\Mail\NotificationMailConsumer;
use App\Mail\NotificationMailOwner;
use App\Models\Booking;
use App\Models\Campus;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $consumer;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->owner = User::factory()->create(['user_type' => 'owner']);
        $this->consumer = User::factory()->create(['user_type' => 'consumer']);
        $campus = Campus::create([
            'name' => 'Main campus',
            'address' => '1 Test Street',
            'meeting_rooms' => 1,
            'user_id' => $this->owner->id,
        ]);
        $this->room = Room::create([
            'room_name' => 'Room A',
            'room_capacity' => 10,
            'room_charges' => 0,
            'campus_id' => $campus->id,
        ]);
    }

    /** The same fields the React booking form sends. */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'roomId' => $this->room->id,
            'date' => now()->addDay()->toDateString(),
            'startTime' => '10:00',
            'endTime' => '11:00',
            'duration' => '1',
            'user' => $this->consumer->toArray(),
        ], $overrides);
    }

    private function book(array $overrides = [])
    {
        Passport::actingAs($this->consumer);

        return $this->postJson('/api/bookingRequest', $this->payload($overrides));
    }

    public function test_booking_is_saved_and_both_people_are_emailed(): void
    {
        $this->book()->assertOk()->assertJsonPath('Booking_data.room_id', $this->room->id);

        $this->assertDatabaseCount('bookings', 1);
        Mail::assertSent(NotificationMailConsumer::class, fn ($mail) => $mail->hasTo($this->consumer->email));
        Mail::assertSent(NotificationMailOwner::class, fn ($mail) => $mail->hasTo($this->owner->email));
    }

    public function test_response_and_email_are_about_the_new_booking(): void
    {
        $this->book();
        $this->book(['startTime' => '14:00', 'endTime' => '15:00'])
            ->assertOk()
            ->assertJsonPath('Booking_data.start_time', '14:00');

        Mail::assertSent(NotificationMailOwner::class, fn ($mail) => $mail->bookingData['startTime'] === '14:00');
    }

    public function test_booking_belongs_to_the_logged_in_user(): void
    {
        $this->book(['user' => ['id' => $this->owner->id]])->assertOk();

        $this->assertSame($this->consumer->id, (int) Booking::sole()->user_id);
    }

    public static function overlappingSlots(): array
    {
        return [
            'same slot' => ['10:00', '11:00'],
            'starts during' => ['10:30', '11:30'],
            'ends during' => ['09:30', '10:30'],
            'inside' => ['10:15', '10:45'],
            'around' => ['09:00', '12:00'],
        ];
    }

    #[DataProvider('overlappingSlots')]
    public function test_overlapping_booking_is_rejected(string $start, string $end): void
    {
        $this->book()->assertOk();

        $this->book(['startTime' => $start, 'endTime' => $end])->assertConflict();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_back_to_back_bookings_are_allowed(): void
    {
        $this->book()->assertOk();
        $this->book(['startTime' => '11:00', 'endTime' => '12:00'])->assertOk();

        $this->assertDatabaseCount('bookings', 2);
    }

    public static function invalidInput(): array
    {
        return [
            'missing room' => [['roomId' => null], 'roomId'],
            'unknown room' => [['roomId' => 999], 'roomId'],
            'past date' => [['date' => '2020-01-01'], 'date'],
            'bad time' => [['startTime' => 'noon'], 'startTime'],
            'ends before it starts' => [['endTime' => '09:00'], 'endTime'],
        ];
    }

    #[DataProvider('invalidInput')]
    public function test_invalid_booking_is_rejected(array $overrides, string $field): void
    {
        $this->book($overrides)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_schedule_lists_upcoming_bookings(): void
    {
        $this->book()->assertOk();

        $this->postJson("/api/bookingSchedule/{$this->consumer->id}")
            ->assertOk()
            ->assertJsonPath('0.0.bookings.name', 'Main campus')
            ->assertJsonPath('0.0.bookings.room', 'Room A');
    }

    public function test_owner_can_add_a_room(): void
    {
        Passport::actingAs($this->owner);

        $this->postJson('/api/addRoom', [
            'campusName' => 'Main campus',
            'rooms' => [['roomName' => 'Room B', 'roomCapacity' => 4, 'roomCharges' => 0]],
        ])->assertOk();

        $this->assertDatabaseHas('rooms', ['room_name' => 'Room B', 'campus_id' => $this->room->campus_id]);
    }
}
