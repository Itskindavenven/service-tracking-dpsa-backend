<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'mdl_item_id', 'qty'];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function mdlItem()
    {
        return $this->belongsTo(MdlItem::class, 'mdl_item_id');
    }
}
