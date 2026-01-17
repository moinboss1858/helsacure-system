<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * Product represents a medicine or item available for order.  A
 * product can be imported from vendors via CSV upload and is
 * automatically indexed in Meilisearch via Laravel Scout.  The
 * searchable fields defined in the `toSearchableArray` method
 * determine which attributes are sent to Meilisearch.
 */
class Product extends Model
{
    use Searchable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vendor',
        'vendor_sku',
        'name',
        'strength',
        'full_name',
        'category',
        'sub_category',
        'mrp',
        'price',
        'prescription_required',
        'is_active',
        'slug',
    ];

    /**
     * Attribute casting.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'mrp' => 'float',
        'price' => 'float',
        'prescription_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Build the array that will be indexed by Meilisearch.  Only
     * relevant attributes are included to keep the search index
     * concise.  Additional filterable and sortable attributes are
     * configured in `config/scout.php`.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'name' => $this->name,
            'strength' => $this->strength,
            'category' => $this->category,
            'sub_category' => $this->sub_category,
            'prescription_required' => $this->prescription_required,
        ];
    }

    /**
     * Reindex all active products in Meilisearch.  This helper
     * function can be invoked from the admin panel to refresh the
     * search index after bulk updates.
     */
    public static function makeAllSearchable(): void
    {
        static::where('is_active', true)->searchable();
    }
}