<?php
namespace App\Http\Controllers\Admin;
use App\Models\Proxy;
use Illuminate\Http\Request;
use Inertia\Inertia;
class ProxyController { public function index(){return Inertia::render('Admin/Proxy', ['proxies'=>Proxy::latest()->get()->map(fn($p)=>$p->only(['id','productCode','name','price','type','status']))]);} public function update(Request $r, Proxy $proxy){$data=$r->validate(['name'=>'required|string|max:255','price'=>'required|numeric|min:0','type'=>'required|string|max:50','status'=>'required|in:active,inactive']);$proxy->update($data);return back()->with('success','Đã cập nhật proxy.');} }
