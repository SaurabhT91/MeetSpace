<?php

namespace Tests\Feature;

use App\Mail\RegistrationMail;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Passport\Passport;
use Tests\TestCase;

class InviteTest extends TestCase
{
    use RefreshDatabase;

    private function invite(string $as, string $email = 'new@example.com', string $token = 'secret-token'): Invite
    {
        return Invite::create([
            'user_id' => User::factory()->create(['user_type' => $as === 'owner' ? 'admin' : 'owner'])->id,
            'senders_name' => 'Sender',
            'receivers_name' => 'New User',
            'receivers_email' => $email,
            'invited_as' => $as,
            'token' => Invite::hashToken($token),
        ]);
    }

    private function register(array $overrides = [])
    {
        return $this->postJson('/api/register', array_merge([
            'name' => 'New User',
            'email' => 'new@example.com',
            'contactNumber' => '9800000000',
            'address' => '1 Test Street',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'token' => 'secret-token',
        ], $overrides));
    }

    public function test_registration_needs_an_invite(): void
    {
        $this->register(['token' => null])
            ->assertStatus(400)
            ->assertJsonPath('errors.token.0', 'An invite is required to register.');

        $this->register(['token' => 'made-up'])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_invite_decides_the_account_type(): void
    {
        $this->invite('consumer');

        $this->register(['type' => 'owner'])->assertOk();

        $this->assertSame('consumer', User::where('email', 'new@example.com')->sole()->user_type);
    }

    public function test_owner_invite_creates_an_owner(): void
    {
        $this->invite('owner');

        $this->register()->assertOk();

        $this->assertSame('owner', User::where('email', 'new@example.com')->sole()->user_type);
    }

    public function test_an_invite_works_only_once(): void
    {
        $this->invite('consumer');

        $this->register()->assertOk();
        $this->register(['email' => 'second@example.com'])->assertForbidden();

        $this->assertDatabaseHas('invites', ['receivers_email' => 'new@example.com', 'invite_status' => 'accepted']);
    }

    public function test_invite_only_works_for_the_invited_email(): void
    {
        $this->invite('consumer');

        $this->register(['email' => 'someone-else@example.com'])
            ->assertForbidden()
            ->assertJsonPath('errors.token.0', 'Register with the email address the invite was sent to.');
    }

    public function test_admin_invites_owners_and_owner_invites_consumers(): void
    {
        Mail::fake();

        Passport::actingAs(User::factory()->create(['user_type' => 'admin']));
        $this->postJson('/api/sendInvite', [
            'receivers_email' => 'owner@example.org',
            'receivers_name' => 'Future Owner',
            'type' => 'consumer',
        ])->assertOk();

        Passport::actingAs(User::factory()->create(['user_type' => 'owner']));
        $this->postJson('/api/sendInvite', [
            'receivers_email' => 'consumer@example.org',
            'receivers_name' => 'Future Consumer',
            'type' => 'admin',
        ])->assertOk();

        $this->assertSame('owner', Invite::where('receivers_email', 'owner@example.org')->sole()->invited_as);
        $this->assertSame('consumer', Invite::where('receivers_email', 'consumer@example.org')->sole()->invited_as);
        Mail::assertSent(RegistrationMail::class, 2);
    }

    public function test_consumers_cannot_send_invites(): void
    {
        Mail::fake();
        Passport::actingAs(User::factory()->create(['user_type' => 'consumer']));

        $this->postJson('/api/sendInvite', [
            'receivers_email' => 'friend@example.org',
            'receivers_name' => 'Friend',
        ])->assertForbidden();

        $this->assertDatabaseCount('invites', 0);
        Mail::assertNothingSent();
    }

    public function test_sender_is_the_logged_in_user_and_token_is_stored_hashed(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['user_type' => 'owner']);
        $someoneElse = User::factory()->create(['user_type' => 'admin']);
        Passport::actingAs($owner);

        $this->postJson('/api/sendInvite', [
            'receivers_email' => 'friend@example.org',
            'receivers_name' => 'Friend',
            'id' => $someoneElse->id,
            'name' => 'Not Me',
        ])->assertOk();

        $invite = Invite::sole();
        $this->assertSame($owner->id, (int) $invite->user_id);
        $this->assertSame($owner->name, $invite->senders_name);

        Mail::assertSent(RegistrationMail::class, function (RegistrationMail $mail) use ($invite) {
            $token = $mail->details['token'];

            return $invite->token === Invite::hashToken($token) && $invite->token !== $token;
        });
    }

    public function test_existing_users_cannot_be_invited_again(): void
    {
        Mail::fake();
        $existing = User::factory()->create(['user_type' => 'consumer']);
        Passport::actingAs(User::factory()->create(['user_type' => 'owner']));

        $this->postJson('/api/sendInvite', [
            'receivers_email' => $existing->email,
            'receivers_name' => 'Existing User',
        ])->assertUnprocessable();
    }
}
