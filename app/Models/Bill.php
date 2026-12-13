<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'table_session_id',
        'access_token',
        'status',
        'subtotal',
        'tax_rate',
        'service_rate',
        'tax',
        'service',
        'total',
        'requested_at',
        'paid_at',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'tax_rate' => 'float',
        'service_rate' => 'float',
        'tax' => 'integer',
        'service' => 'integer',
        'total' => 'integer',
        'requested_at' => 'datetime',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'bill_orders')
            ->withPivot('subtotal')
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isRequested(): bool
    {
        return $this->status === 'requested';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }
}
