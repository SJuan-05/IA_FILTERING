<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';
    protected $fillable = [
        'prod_id',
        'date',
        'prod_brand',
        'prod_icon',
        'prod_name',
        'prod_name_long',
        'prod_source',
        'prod_unit_price',
        'prod_units',
        'source_type',
        'category',
        'subcategory',
        'tags',
        'embedding'
    ];
}
