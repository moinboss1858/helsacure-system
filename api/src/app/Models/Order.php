<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Order represents a single purchase request from a customer.  An
 * order contains one or more items, an optional prescription file
 * path and status information.  Address information is stored as
 * JSON to allow flexible storage of structured fields such as
 * block/road/house/flat.
 */
class Order extends Model
{
    protected $fillable = [
        'customer_name',
        'phone',
        'address_json',
        'notes',
        'prescription_file_path',
        'status',
        'total_estimated',
    ];

    protected $casts = [
        'address_json' => 'array',
        'total_estimated' => 'float',
    ];

    /**
     * Get the items that belong to the order.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}