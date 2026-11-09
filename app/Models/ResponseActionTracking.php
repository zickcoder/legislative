<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResponseActionTracking extends Model
{
    use HasFactory;

    protected $table = 'response_action_tracking';

    protected $fillable = [
        'action_reference', 'issue_id', 'tracking_status', 'committee_decision',
        'action_taken_notes', 'justification_notes', 'finalized_at', 'created_by', 'updated_by',
    ];

    protected $casts = ['finalized_at' => 'datetime'];

    public function issue() { return $this->belongsTo(Issue::class); }
    public function histories() { return $this->hasMany(ResponseActionHistory::class)->orderBy('changed_at'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function updater() { return $this->belongsTo(User::class, 'updated_by'); }

    public function isFinalized(): bool { return !is_null($this->finalized_at); }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'pending_deliberation' => 'Pending Deliberation',
            'deferred' => 'Deferred / Postponed',
            'referred_to_twg' => 'Referred to TWG',
            'resolved' => 'Resolved',
            default => str($status ?? '')->headline(),
        };
    }

    public static function decisionLabel(?string $decision): string
    {
        return match ($decision) {
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'amended' => 'Amended',
            default => '—',
        };
    }
}
