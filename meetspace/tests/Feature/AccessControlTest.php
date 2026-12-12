<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $type): User
    {
        return User::factory()->create(['user_type' => $type]);
    }

    private function campusOf(User $owner, string $name = 'Main campus'): Campus
    {
        return Campus::create([
            'name' => $name,
            'address' => '1 Test Street',
            'meeting_rooms' => 1,
            'user_id' => $owner->id,
        ]);
    }

    private array $room = ['roomName' => 'Room A', 'roomCapacity' => 4, 'roomCharges' => 0];

    public function test_user_list_needs_a_login(): void
    {
        $admin = $this->user('admin');

        $this->postJson('/api/getUsers/admins', ['id' => $admin->id])->assertUnauthorized();
    }

    public function test_only_admins_can_list_users(): void
    {
        $admin = $this->user('admin');

        foreach (['owner', 'consumer'] as $type) {
            Passport::actingAs($this->user($type));
            $this->postJson('/api/getUsers/admins', ['id' => $admin->id])->assertForbidden();
        }

        Passport::actingAs($admin);
        $this->postJson('/api/getUsers/owners')->assertOk()->assertJsonCount(1);
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'contactNumber' => '9800000000',
            'address' => '1 Test Street',
            'type' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(400)->assertJsonPath('errors.token.0', 'An invite is required to register.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_users_only_see_their_own_schedule(): void
    {
        $user = $this->user('consumer');
        Passport::actingAs($user);

        $this->postJson("/api/bookingSchedule/{$user->id}")->assertOk();
        $this->postJson("/api/bookingSchedule/{$this->user('consumer')->id}")->assertForbidden();
    }

    public function test_consumers_cannot_add_a_campus_or_rooms(): void
    {
        $this->campusOf($this->user('owner'));
        Passport::actingAs($this->user('consumer'));

        $this->postJson('/api/addCampus', ['premiseName' => 'Mine', 'premiseAddress' => 'Here', 'rooms' => 1])
            ->assertForbidden();
        $this->postJson('/api/addRoom', ['campusName' => 'Main campus', 'rooms' => [$this->room]])
            ->assertForbidden();
    }

    public function test_new_campus_belongs_to_the_logged_in_owner(): void
    {
        $owner = $this->user('owner');
        Passport::actingAs($owner);

        $this->postJson('/api/addCampus', [
            'premiseName' => 'New campus',
            'premiseAddress' => '2 Test Street',
            'rooms' => 1,
            'id' => $this->user('owner')->id,
        ])->assertOk();

        $this->assertSame($owner->id, (int) Campus::sole()->user_id);
    }

    public function test_owner_cannot_add_rooms_to_another_owners_campus(): void
    {
        $this->campusOf($this->user('owner'));
        Passport::actingAs($this->user('owner'));

        $this->postJson('/api/addRoom', ['campusName' => 'Main campus', 'rooms' => [$this->room]])
            ->assertNotFound();
        $this->assertDatabaseCount('rooms', 0);
    }

    public function test_owner_only_sees_their_own_campuses(): void
    {
        $other = $this->user('owner');
        $this->campusOf($other, 'Other campus');
        $owner = $this->user('owner');
        $this->campusOf($owner, 'My campus');
        Passport::actingAs($owner);

        $this->postJson('/api/ownersCampusAndRooms', ['ownerId' => $other->id])
            ->assertOk()
            ->assertJsonCount(1, 'CampusesWithRooms')
            ->assertJsonPath('CampusesWithRooms.0.campus.name', 'My campus');
    }
}
