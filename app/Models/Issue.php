<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Issue extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_reference',
        'issue_title',
        'target_issue',
        'urgency_level',
        'issue_details',
        'status',
        'source',
        'created_by',
        'logged_by',
        'logged_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function feedbacks()
    {
        return $this->belongsToMany(
            PublicFeedback::class,
            'issue_feedback',
            'issue_id',
            'feedback_id'
        )->withTimestamps();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logger()
    {
        return $this->belongsTo(User::class, 'logged_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function responseActionTracking()
    {
        return $this->hasOne(ResponseActionTracking::class, 'issue_id');
    }
}
