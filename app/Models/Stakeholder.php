<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'stakeholder_type',
    'organization',
    'email',
    'phone',
    'address',
    'notes',
    'status'
])]
class Stakeholder extends Model
{
    use HasFactory;

    /**
     * Get the invitations for the stakeholder.
     */
    public function invitations()
    {
        return $this->hasMany(HearingInvitation::class);
    }
}