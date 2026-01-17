<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * OrderItem relates an order to a product and records the
 * medicine name, strength and quantity.  Items can optionally
 * reference a Product record; if a free‑text medicine is
 * supplied the `product_id` will be null and the name/strength
 * fields will capture the free text.
 */
class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'medicine_name',
        'strength',
        'quantity',
        'unit_price',
        'mrp',
        'prescription_required',
    ];

    protected $casts = [
        'quantity' => 'int',
        'unit_price' => 'float',
        'mrp' => 'float',
        'prescription_required' => 'boolean',
    ];

    /**
     * The parent order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The associated product, if any.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}