<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuivicraftOrderDetail extends Model
{
    protected $table = 'quivicraft_order_details';

    protected $fillable = [
        'quivicraft_order_id',
        'order_id',
        'serve_id',
        'care_id',
        'total_price',
        'date',
        'delivery_option',
        'serve_category_id',
        'care_category_id',
        'build_date',
    ];

    protected $dates = ['date', 'build_date'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
