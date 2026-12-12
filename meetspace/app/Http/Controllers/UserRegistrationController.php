<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserRegistrationController extends Controller
{
    public function register(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'name' => ['required', 'string', 'max:50', 'min:3'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
                'contactNumber' => ['required', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10'],
                'address' => ['required', 'string', 'max:255', 'min:3'],
                'token' => ['required', 'string'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ], [
                'name.required' => 'Name is required.',
                'name.string' => 'Name should be a string.',
                'name.min' => 'Name should contain minimum 3 characters.',
                'email.required' => 'Email is required.',
                'email.email' => 'Email is not in proper format.',
                'email.unique' => 'Email has already been taken.',
                'contactNumber.required' => 'Contact Number is required.',
                'contactNumber.regex' => 'Contact Number is not in proper format.',
                'contactNumber.min' => 'Contact Number should consist of at least 10 digits.',
                'address.required' => 'Address is required.',
                'address.string' => 'Address should be a string.',
                'address.min' => 'Address should contain minimum 3 characters.',
                'password.required' => 'Password is required.',
                'password.confirmed' => 'Passwords do not match.',
                'token.required' => 'An invite is required to register.',
            ]);

            // The account type comes from the invite, never from the request,
            // and each invite can only be used once, by the address it was sent to.
            $registered = DB::transaction(function () use ($validatedData) {
                $invite = Invite::findPending($validatedData['token']);
                if ($invite) {
                    $invite = Invite::whereKey($invite->id)->lockForUpdate()->first();
                }

                if (! $invite || $invite->invite_status !== 'pending') {
                    return 'This invite is not valid or has already been used.';
                }

                if (strcasecmp($invite->receivers_email, $validatedData['email']) !== 0) {
                    return 'Register with the email address the invite was sent to.';
                }

                User::create([
                    'name' => $validatedData['name'],
                    'email' => $validatedData['email'],
                    'contact_number' => $validatedData['contactNumber'],
                    'address' => $validatedData['address'],
                    'user_type' => $invite->invited_as,
                    'password' => Hash::make($validatedData['password']),
                ]);

                $invite->update(['invite_status' => 'accepted']);

                return true;
            });

            if ($registered !== true) {
                return response()->json([
                    'error' => 'User registration failed',
                    'errors' => ['token' => [$registered]],
                ], 403);
            }

            return response()->json(['message' => 'User registered successfully'], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {

            $errors = $e->validator->errors()->toArray();
            return response()->json(['error' => 'User registration failed', 'errors' => $errors], 400);
        } catch (\Exception $e) {

            Log::error('User registration failed: ' . $e->getMessage());
            return response()->json(['error' => 'User registration failed'], 500);
        }
    }
}

