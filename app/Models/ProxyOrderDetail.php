<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProxyOrderDetail extends Model { protected $fillable=['order_id','proxy_id_api','token','host','username','password','port_http','port_socks5','ip_public','proxy_exp']; protected $casts=['proxy_exp'=>'datetime']; public function order(){return $this->belongsTo(ProxyOrder::class,'order_id');} }
