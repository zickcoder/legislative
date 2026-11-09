<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'document_type',
        'year',
        'description',
        'reference_number',
        'file_path',
        'file_name',
        'file_size',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getDocumentTypeLabel(): string
    {
        return match ($this->document_type) {
            'ordinance'        => 'Ordinance',
            'resolution'       => 'Resolution',
            'committee_report' => 'Committee Report',
            'minutes'          => 'Minutes',
            'other'            => 'Other',
            default            => ucfirst($this->document_type),
        };
    }
}

