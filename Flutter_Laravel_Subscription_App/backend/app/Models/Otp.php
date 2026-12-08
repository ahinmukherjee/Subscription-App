<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    protected $fillable = [
        'phone',
        'otp_hash',
        'expires_at',
        'verified_at',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'expires_at'  => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    // ─── Helper methods ───────────────────────────────────────────────────────

    /** OTP has not been used yet. */
    public function isUnused(): bool
    {
        return $this->verified_at === null;
    }

    /** OTP is still within its 5-minute validity window. */
    public function isNotExpired(): bool
    {
        return $this->expires_at->isFuture();
    }

    /** Attempt count is within the safe limit (max 5). */
    public function hasAttemptsLeft(): bool
    {
        return $this->attempts < 5;
    }
}
