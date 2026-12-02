<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProxyOrder extends Model { protected $fillable=['user_id','order_code','proxy_id','price','qty','days','total_price','status','details']; public function user(){return $this->belongsTo(User::class);} public function proxy(){return $this->belongsTo(Proxy::class);} public function items(){return $this->hasMany(ProxyOrderDetail::class,'order_id');} }
