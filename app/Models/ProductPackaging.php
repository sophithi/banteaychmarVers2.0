<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;

class ProductPackaging extends Model
{
    protected $guarded = ['id'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function isCaseCount(): bool
    {
        return $this->units_per_case > 0
            && $this->amount == $this->units_per_case
            && in_array(strtolower(trim((string) $this->unit)), ['កញ្ចប់', 'pack', 'packs', 'packet', 'packets'], true);
    }

    public function hasPackSize(): bool
    {
        return $this->amount > 0 && filled($this->unit) && ! $this->isCaseCount();
    }

    public function packSize(): ?string
    {
        return $this->hasPackSize()
            ? BigDecimal::of($this->amount)->stripTrailingZeros().' '.trim($this->unit)
            : null;
    }

    public function caseTotal(): ?string
    {
        if (! $this->hasPackSize() || ! $this->units_per_case) {
            return null;
        }

        $unit = trim($this->unit);
        $largerUnit = match (strtolower($unit)) {
            'ក្រាម' => 'គីឡូក្រាម',
            'មីលីលីត្រ' => 'លីត្រ',
            'g' => 'kg',
            'ml' => 'L',
            'គីឡូក្រាម', 'លីត្រ', 'kg', 'l' => null,
            default => false,
        };
        if ($largerUnit === false) {
            return null;
        }

        $total = BigDecimal::of($this->amount)->multipliedBy($this->units_per_case);
        if ($largerUnit && $total->isGreaterThanOrEqualTo(1000)) {
            $total = $total->withPointMovedLeft(3);
            $unit = $largerUnit;
        }

        return $total->stripTrailingZeros().' '.$unit;
    }
}
