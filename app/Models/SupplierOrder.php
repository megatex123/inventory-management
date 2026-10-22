<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierOrder extends Model
{
    use SoftDeletes;

    protected $table = 'supplier_orders';

    protected $fillable = [
        'supplier_order_id',
        'invoice_id',
        'supplier_id',
        'order_date',
        'cost_overall',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'order_date' => 'datetime',
        'cost_overall' => 'decimal:2',
    ];

    public function supplier()
    {
        return $this->belongsTo(Suppliers::class, 'supplier_id');
    }
}
