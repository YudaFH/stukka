<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventDocumentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_document_id',
        'sort_order',
        'row_type',
        'description',
        'quantity',
        'unit',
        'duration',
        'duration_unit',
        'unit_price',
        'is_included',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'duration' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'is_included' => 'boolean',
            'subtotal' => 'decimal:2',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(EventDocument::class, 'event_document_id');
    }
}
