<?php
namespace App\Http\Controllers;
use App\Services\PharmacyCatalog as Catalog;
use Illuminate\Http\Request;
class PharmacyCatalogController extends Controller {
    public function index(Request $r,string $kind) {
        $ctx=Catalog::scope($r->user(),$kind);
        $filters=$r->validate(['q'=>'nullable|string|max:180','status'=>'nullable|in:active,inactive,pending']);
        $rows=Catalog::listing($r->user(),$kind,$filters['q']??'',$filters['status']??'');
        return view('pharmacy.catalog.index',compact('ctx','kind','rows','filters'));
    }
    public function create(Request $r,string $kind) {
        $ctx=Catalog::scope($r->user(),$kind);
        abort_unless(Catalog::canEdit($r->user(),$kind),403);
        $row=null; return view('pharmacy.catalog.form',compact('ctx','kind','row'));
    }
    public function edit(Request $r,string $kind,int $entry) {
        $ctx=Catalog::scope($r->user(),$kind);$row=Catalog::get($r->user(),$kind,$entry);
        abort_unless(Catalog::canEdit($r->user(),$kind,$row),403);
        return view('pharmacy.catalog.form',compact('ctx','kind','row'));
    }
    public function store(Request $r,string $kind) {
        Catalog::create($r->user(),$kind,$r->all());
        return redirect()->route('pharmacy.catalog.index',$kind)->with('success','Cadastro registrado com sucesso.');
    }
    public function update(Request $r,string $kind,int $entry) {
        $v=$r->validate(['version'=>'required|integer|min:1']);
        Catalog::update($r->user(),$kind,$entry,(int)$v['version'],$r->all());
        return redirect()->route('pharmacy.catalog.index',$kind)->with('success','Cadastro atualizado com sucesso.');
    }
    public function status(Request $r,string $kind,int $entry) {
        $v=$r->validate(['version'=>'required|integer|min:1','status'=>'required|in:active,inactive']);
        Catalog::changeStatus($r->user(),$kind,$entry,(int)$v['version'],$v['status']);
        return redirect()->route('pharmacy.catalog.index',$kind)->with('success','Situação atualizada com sucesso.');
    }
    public function history(Request $r,string $kind,int $entry) {
        $ctx=Catalog::scope($r->user(),$kind);$row=Catalog::get($r->user(),$kind,$entry);
        $events=Catalog::history($r->user(),$kind,$entry);
        return view('pharmacy.catalog.history',compact('ctx','kind','row','events'));
    }
}
