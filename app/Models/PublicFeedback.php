<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PublicFeedback extends Model
{
    use HasFactory;

    protected $table = 'public_feedbacks';

    protected $fillable = [
        'hearing_id',
        'hearing_registration_id',
        'feedback_type',
        'feedback_title',
        'stance',
        'feedback_details',
        'created_by',
    ];


    public function hearing()
    {
        return $this->belongsTo(Hearing::class);
    }

    public function hearingRegistration()
    {
        return $this->belongsTo(HearingRegistration::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

	public function issues()
	{
	    return $this->belongsToMany(
	        Issue::class,
	        'issue_feedback',
	        'feedback_id',
	        'issue_id'
	    )->withTimestamps();
	}
}