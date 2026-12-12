<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invite extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $hidden = ['token'];

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The pending invite for this emailed token, if there is one.
     */
    public static function findPending(?string $token): ?self
    {
        if (! $token) {
            return null;
        }

        return static::where('token', static::hashToken($token))
            ->where('invite_status', 'pending')
            ->first();
    }

    public function invite()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
