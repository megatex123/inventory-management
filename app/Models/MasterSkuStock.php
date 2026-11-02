<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterSkuStock extends Model
{
    protected $table = 'master_sku_stocks';

    protected $fillable = [
        'master_sku_id',
        'destination_id',
        'current_stock',
    ];

    protected $casts = [
        'master_sku_id' => 'integer',
        'destination_id' => 'integer',
        'current_stock' => 'integer',
    ];

    public function masterSku()
    {
        return $this->belongsTo(MasterSku::class, 'master_sku_id');
    }

    public function destination()
    {
        return $this->belongsTo(Destination::class, 'destination_id');
    }
}
