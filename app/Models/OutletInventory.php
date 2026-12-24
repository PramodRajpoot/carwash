<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutletInventory extends Model
{
    use HasFactory;

    protected $fillable = [
        'franchisee_id',
        'item_name',
        'sku',
        'category',
        'quantity',
        'unit',
        'min_stock_level',
        'unit_cost',
        'supplier_name',
        'notes',
        'last_restocked_at',
    ];

    protected $casts = [
        'quantity'          => 'float',
        'min_stock_level'   => 'float',
        'unit_cost'         => 'float',
        'last_restocked_at' => 'date:Y-m-d',
    ];

    public function franchisee()
    {
        return $this->belongsTo(Franchisee::class);
    }
}
