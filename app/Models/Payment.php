<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'bill_id',
        'method',
        'amount',
        'tendered_amount',
        'change_amount',
        'status',
        'reference',
        'gateway_transaction_id',
        'gateway_qr_url',
        'gateway_charge_token',
        'gateway_charge_lease_until',
        'overpayment_detected_at',
        'received_by',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'tendered_amount' => 'integer',
        'change_amount' => 'integer',
        'gateway_charge_lease_until' => 'datetime',
        'overpayment_detected_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
