<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menus';

    public $timestamps = false;

    protected $fillable = [
        'kantin_id',
        'nama_menu',
        'harga',
        'stok',
        'discount_percentage',
        'deskripsi',
        'gambar',
    ];

    protected $casts = [
        'harga'               => 'double',
        'discount_percentage' => 'double',
        'kantin_id'           => 'integer',
    ];

    /**
     * Get the kantin that owns the menu.
     */
    public function kantin()
    {
        return $this->belongsTo(Kantin::class, 'kantin_id');
    }

    /**
     * Get the price after discount.
     */
    public function getPriceAfterDiscountAttribute(): float
    {
        return $this->harga - ($this->harga * ($this->discount_percentage / 100));
    }

    /**
     * Scope to only include menus with active discounts.
     */
    public function scopeDiscounted($query)
    {
        return $query->where('discount_percentage', '>', 0);
    }
}
