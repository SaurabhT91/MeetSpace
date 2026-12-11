<?php

namespace App\Http\Controllers;

use App\Mail\NotificationMailConsumer;
use App\Mail\NotificationMailOwner;
use App\Models\Booking;
use App\Models\Campus;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookMeetingRoomController extends Controller
{
    public function meetingRoomInfo()
    {

        $campuses = Campus::all();
        $rooms = Room::all();

        $responseData = [
            'campuses' => $campuses,
            'rooms' => $rooms
        ];
        return response()->json($responseData, 200);
    }

    public function bookingRequest(Request $request)
    {
        $data = $request->validate([
            'roomId' => ['required', 'integer', 'exists:rooms,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'duration' => ['required', 'integer', 'min:1'],
        ], [
            'roomId.required' => 'Select a room to book.',
            'roomId.exists' => 'This room does not exist.',
            'date.after_or_equal' => 'The booking date cannot be in the past.',
            'endTime.after' => 'The meeting must end after it starts.',
        ]);

        $booking = DB::transaction(function () use ($data, $request) {
            // Lock the room so two requests for the same slot can't both
            // pass the clash check before either one is saved.
            Room::whereKey($data['roomId'])->lockForUpdate()->first();

            $clash = Booking::where('room_id', $data['roomId'])
                ->whereDate('date', $data['date'])
                ->where('start_time', '<', $data['endTime'])
                ->where('end_time', '>', $data['startTime'])
                ->exists();

            if ($clash) {
                return null;
            }

            return Booking::create([
                'user_id' => $request->user()->id,
                'room_id' => $data['roomId'],
                'date' => $data['date'],
                'start_time' => $data['startTime'],
                'end_time' => $data['endTime'],
                'duration' => $data['duration'],
            ]);
        });

        if (! $booking) {
            return response()->json(['message' => 'Sorry booking slot is not available'], 409);
        }

        $this->sendBookingEmails($booking);

        return response()->json(['message' => 'Booking created Successfully', 'Booking_data' => $booking], 200);
    }

    public function bookingSchedule(Request $request, $id)
    {
        abort_unless($request->user()->id === (int) $id, 403, 'You can only see your own bookings.');

        $bookings = Booking::with('room.campus')
            ->where('user_id', $id)
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->map(fn (Booking $booking) => [
                'bookings' => [
                    'address' => $booking->room->campus->address,
                    'name' => $booking->room->campus->name,
                    'room' => $booking->room->room_name,
                    'startTime' => $booking->start_time,
                    'endTime' => $booking->end_time,
                    'date' => $booking->date,
                ],
            ]);

        return response()->json([$bookings]);
    }

    /**
     * Email the person who booked and the campus owner. The booking is
     * already saved, so a mail failure is logged and not returned.
     */
    private function sendBookingEmails(Booking $booking): void
    {
        $consumer = $booking->user;
        $campus = $booking->room->campus;
        $owner = $campus->user;

        $details = [
            'bookingID' => $booking->id,
            'userID' => $consumer->id,
            'userName' => $consumer->name,
            'campusName' => $campus->name,
            'campusOwner' => $owner->name,
            'campusAddress' => $campus->address,
            'RoomName' => $booking->room->room_name,
            'Date' => $booking->date,
            'startTime' => $booking->start_time,
            'endTime' => $booking->end_time,
        ];

        $mails = [
            [$consumer->email, new NotificationMailConsumer($details)],
            [$owner->email, new NotificationMailOwner($details)],
        ];

        foreach ($mails as [$to, $mail]) {
            try {
                Mail::to($to)->send($mail);
            } catch (\Exception $e) {
                Log::error("Failed to send email for booking {$booking->id}: ".$e->getMessage());
            }
        }
    }
}
