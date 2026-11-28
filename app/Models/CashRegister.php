<?php

namespace App\Models;

use App\Enums\CashRegisterStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    use HasFactory;

    protected $fillable = [
        'shift_code',
        'terminal_id',
        'cashier_id',
        'cashier_name',
        'opening_cash',
        'expected_cash',
        'actual_cash',
        'difference',
        'status',
        'opening_notes',
        'closing_notes',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CashRegisterStatus::class,
            'opening_cash' => 'integer',
            'expected_cash' => 'integer',
            'actual_cash' => 'integer',
            'difference' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isOpen(): bool
    {
        return $this->status === CashRegisterStatus::OPEN;
    }

    public function getFormattedOpeningCashAttribute(): string
    {
        return 'Rp ' . number_format($this->opening_cash, 0, ',', '.');
    }

    public function getFormattedExpectedCashAttribute(): string
    {
        return 'Rp ' . number_format($this->expected_cash, 0, ',', '.');
    }
}
