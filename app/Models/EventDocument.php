<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'scheduled_event_id',
        'type',
        'document_number',
        'document_date',
        'company_name',
        'pic_name',
        'event_name',
        'loading_date_gr',
        'show_day',
        'location',
        'subtotal',
        'discount_amount',
        'ppn_percent',
        'ppn_amount',
        'total_amount',
        'dp_amount',
        'status',
        'notes_terms',
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'city',
        'signer_name',
        'signer_role',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'ppn_percent' => 'decimal:2',
            'ppn_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'dp_amount' => 'decimal:2',
        ];
    }

    public function scheduledEvent(): BelongsTo
    {
        return $this->belongsTo(ScheduledEvent::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EventDocumentItem::class)->orderBy('sort_order', 'asc');
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->dp_amount);
    }

    public static function defaultTermsText(string $type = 'quotation'): string
    {
        if ($type === 'invoice') {
            return "1. Tata Cara Pembayaran :\n"
                . "- Pembayaran dilakukan sesuai termin yang telah disepakati\n"
                . "- Pelunasan maksimum 1 hari kerja setelah event dilaksanakan\n"
                . "2. Harga tercantum tidak termasuk :\n"
                . "- Makan Crew";
        }

        return "1. Tata Cara Pembayaran :\n"
            . "- 50% pada saat harga telah disepakati\n"
            . "- 50% Pelunasan maksimum 1 hari kerja setelah event dilaksanakan\n"
            . "2. Harga tercantum tidak termasuk :\n"
            . "- Makan Crew";
    }

    public static function generateNextNumber(string $type = 'quotation'): string
    {
        $romans = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $monthRoman = $romans[(int) date('n')] ?? 'XII';
        $year = date('Y');
        $code = $type === 'invoice' ? 'INV' : 'Q';

        $existingNumbers = static::where('type', $type)
            ->whereYear('created_at', $year)
            ->pluck('document_number');

        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            if (preg_match('/^(\d+)\//', (string) $num, $m)) {
                $val = (int) $m[1];
                if ($val > $maxSeq) {
                    $maxSeq = $val;
                }
            }
        }

        $count = max($existingNumbers->count(), $maxSeq) + 1;

        do {
            $seq = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $candidate = "{$seq}/STK/{$code}/{$monthRoman}/{$year}";
            $exists = static::where('document_number', $candidate)->exists();
            $count++;
        } while ($exists);

        return $candidate;
    }
}
