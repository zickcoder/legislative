<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResponseActionHistory extends Model
{
    use HasFactory;

    protected $table = 'response_action_histories';
    public $timestamps = false;

    protected $fillable = [
        'response_action_tracking_id', 'previous_status', 'new_status', 'committee_decision',
        'action_taken_notes', 'justification_notes', 'changed_by', 'changed_at',
    ];

    protected $casts = ['changed_at' => 'datetime'];

    public function tracking() { return $this->belongsTo(ResponseActionTracking::class, 'response_action_tracking_id'); }
    public function changedBy() { return $this->belongsTo(User::class, 'changed_by'); }
}
