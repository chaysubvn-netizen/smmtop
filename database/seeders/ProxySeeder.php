<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use App\Models\Proxy;
class ProxySeeder extends Seeder { public function run(): void { $r=Http::timeout(20)->get('https://api.muaproxy.shop/api/proxy/list'); foreach((array)data_get($r->json(),'data',[]) as $p){ Proxy::updateOrCreate(['productCode'=>$p['productCode']],['name'=>$p['name']??$p['productCode'],'price'=>$p['price']??0,'type'=>$p['type']??'xoay','info'=>$p,'status'=>'active']); } } }
