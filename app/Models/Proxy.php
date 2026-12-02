<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Proxy extends Model { protected $fillable=['productCode','name','price','price_2','type','remark','info','img','status']; protected $casts=['info'=>'array','price'=>'decimal:2','price_2'=>'decimal:2']; }
