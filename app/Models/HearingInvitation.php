<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HearingInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'hearing_id',
        'stakeholder_id',
        'token_hash',
        'token_expires_at',
        'otp_hash',
        'otp_expires_at',
        'otp_attempts',
        'invitation_status',
        'accepted_at',
        'confirmed_name',
        'confirmed_organization',
        'confirmed_contact',
        'confirmed_at',
        'used_at',
        'created_by',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'otp_expires_at'   => 'datetime',
        'accepted_at'      => 'datetime',
        'confirmed_at'     => 'datetime',
        'used_at'          => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    /**
     * Get the hearing that the invitation belongs to.
     */
    public function hearing()
    {
        return $this->belongsTo(Hearing::class);
    }

    /**
     * Get the stakeholder that the invitation is for.
     */
    public function stakeholder()
    {
        return $this->belongsTo(Stakeholder::class);
    }

    /**
     * Get the user that created the invitation.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Check if the invitation is pending.
     */
    public function isPending()
    {
        return $this->invitation_status === 'pending';
    }

    /**
     * Check if the invitation is accepted.
     */
    public function isAccepted()
    {
        return $this->invitation_status === 'accepted';
    }

    /**
     * Check if the invitation is expired.
     */
    public function isExpired()
    {
        return $this->invitation_status === 'expired';
    }

    /**
     * Check if the invitation is cancelled.
     */
    public function isCancelled()
    {
        return $this->invitation_status === 'cancelled';
    }

    /**
     * Check if the token is valid (not expired and pending).
     */
    public function isTokenValid()
    {
        return $this->isPending() && $this->token_expires_at && $this->token_expires_at->isFuture();
    }

    /**
     * Check if the OTP is valid (not expired and pending).
     */
    public function isOtpValid()
    {
        return $this->isPending() && $this->otp_expires_at && $this->otp_expires_at->isFuture();
    }

    /**
     * Check if OTP attempts are exhausted.
     */
    public function isOtpAttemptsExhausted()
    {
        return $this->otp_attempts >= 5;
    }
}