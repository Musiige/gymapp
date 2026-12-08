<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const CATEGORIES = [
        'rent'        => ['label' => 'Rent',                        'icon' => '🏢'],
        'utilities'   => ['label' => 'Utilities (power, water, internet)', 'icon' => '💡'],
        'salaries'    => ['label' => 'Salaries & Wages',            'icon' => '👥'],
        'equipment'   => ['label' => 'Equipment Purchase',          'icon' => '🏋️'],
        'maintenance' => ['label' => 'Repairs & Maintenance',       'icon' => '🔧'],
        'supplies'    => ['label' => 'Cleaning & Supplies',         'icon' => '🧴'],
        'marketing'   => ['label' => 'Marketing & Ads',             'icon' => '📣'],
        'licences'    => ['label' => 'Licences, Taxes & Insurance', 'icon' => '📄'],
        'other'       => ['label' => 'Other',                       'icon' => '📦'],
    ];

    /**
     * Not a selectable category. Trainer allowance payments (type = 'payment'
     * in allowance_entries) are pulled in automatically so they're never typed twice.
     */
    public const ALLOWANCE_CATEGORY = ['label' => 'Trainer Allowances', 'icon' => '💰'];

    public const PAYMENT_METHODS = [
        'cash'         => 'Cash',
        'mobile_money' => 'Mobile Money',
        'bank'         => 'Bank',
    ];

    protected $fillable = [
        'date',
        'category',
        'description',
        'amount',
        'payment_method',
        'recorded_by',
    ];

    protected $casts = [
        'date'   => 'date',
        'amount' => 'decimal:2',
    ];

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? ucfirst($this->category);
    }

    public function getCategoryIconAttribute(): string
    {
        return self::CATEGORIES[$this->category]['icon'] ?? '📦';
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method);
    }

    public static function categoryMeta(string $key): array
    {
        if ($key === 'trainer_allowances') {
            return self::ALLOWANCE_CATEGORY;
        }

        return self::CATEGORIES[$key] ?? ['label' => ucfirst($key), 'icon' => '📦'];
    }

    /** Total money spent in a period: recorded expenses + allowance payments made to trainers. */
    public static function monthTotal(Carbon $start, Carbon $end): float
    {
        $manual = (float) static::whereBetween('date', [$start->toDateString(), $end->toDateString()])->sum('amount');

        $allowances = (float) AllowanceEntry::where('type', 'payment')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        return $manual + $allowances;
    }
}
