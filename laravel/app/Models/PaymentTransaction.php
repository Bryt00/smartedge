<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'finance_record_id',
        'student_id',
        'transaction_reference',
        'external_reference',
        'phone_number',
        'amount',
        'currency',
        'channel',
        'status',
        'payer_message',
        'payee_note',
        'gateway_response',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function financeRecord(): BelongsTo
    {
        return $this->belongsTo(FinanceRecord::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }
}
