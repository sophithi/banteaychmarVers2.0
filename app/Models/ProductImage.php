<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $guarded = ['id'];

    public function pouchStyle(): string
    {
        return match (true) {
            str_starts_with($this->path, 'showcase/mayo-pack-') => 'mayo-pack',
            str_starts_with($this->path, 'showcase/mayonnaise-') => 'mayo',
            str_starts_with($this->path, 'showcase/pizza-sauce-') => 'pizza',
            default => 'custom',
        };
    }

    public function cartonStyle(): ?string
    {
        return match (true) {
            str_starts_with($this->path, 'showcase/mayo-carton-') => 'mayo',
            str_starts_with($this->path, 'showcase/pizza-carton-') => 'pizza',
            default => null,
        };
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
