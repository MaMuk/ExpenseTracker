<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'filename',
        'merchant',
        'total_amount',
        'receipt_date',
        'data',
        'status',
        'owner_id',
    ];

    protected $casts = [
        'data' => 'array',
        'receipt_date' => 'datetime',
        'total_amount' => 'integer',
        'status' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
