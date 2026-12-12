<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationMail;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InvitationController extends Controller
{
    /**
     * Who each account type may invite: admins bring in campus owners,
     * owners bring in the consumers who book their rooms.
     */
    private const CAN_INVITE = [
        'admin' => 'owner',
        'owner' => 'consumer',
    ];

    public function sendInvite(Request $request)
    {
        $sender = $request->user();
        $invitedAs = self::CAN_INVITE[$sender->user_type] ?? null;

        if ($invitedAs === null) {
            return response()->json(['message' => 'Your account cannot send invites'], 403);
        }

        $request->validate([
            'receivers_email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique(Invite::class, 'receivers_email'),
                Rule::unique(User::class, 'email'),
            ],
            'receivers_name' => ['required', 'string', 'max:255', 'min:3'],
        ]);

        $token = Str::random(40);

        $invite = Invite::create([
            'user_id' => $sender->id,
            'senders_name' => $sender->name,
            'receivers_name' => $request->receivers_name,
            'receivers_email' => $request->receivers_email,
            'invited_as' => $invitedAs,
            'token' => Invite::hashToken($token),
        ]);

        try {
            Mail::to($invite->receivers_email)->send(new RegistrationMail([
                'name' => $invite->receivers_name,
                'content' => 'This is an email to invite you to register to MeetSpace',
                'token' => $token,
                'invitingTo' => $invitedAs,
            ]));
        } catch (\Exception $e) {
            Log::error('Failed to send invite email: ' . $e->getMessage());
            // Without the email nobody can use the invite, and it would block a retry.
            $invite->delete();

            return response()->json(['message' => 'Failed to send email'], 500);
        }

        return response()->json(['message' => 'Email sent successfully'], 200);
    }
}
