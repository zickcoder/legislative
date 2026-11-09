<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'hearing_id',
    'session_type',
    'token',
    'is_active',
    'expires_at',
])]
class DynamicQrSession extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function hearing()
    {
        return $this->belongsTo(Hearing::class);
    }
}
