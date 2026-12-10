<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price_is_from' => 'boolean'];
    }

    public function priceLabel(): string
    {
        return ($this->price_is_from ? 'mulai ' : '').rupiah($this->price);
    }
}
