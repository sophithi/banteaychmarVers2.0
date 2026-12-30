<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = ['id'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->ordered();
    }

    public function packs()
    {
        return $this->hasMany(ProductPackaging::class)->ordered();
    }

    public function displayPacks(): Collection
    {
        // Older entries can repeat the case count in a separate "10 packs" row.
        $counts = $this->packs->filter(fn ($pack) => $pack->hasPackSize())
            ->pluck('units_per_case');

        return $this->packs->reject(fn ($pack) => $pack->isCaseCount()
            && $counts->contains($pack->units_per_case));
    }
}
