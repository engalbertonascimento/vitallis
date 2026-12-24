<?php
namespace App\Http\Controllers;

use App\Services\WorkContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserContextController extends Controller
{
    public function index()
    {
        return view('contexts.index');
    }

    public function update(Request $request)
    {
        $rules=[];
        foreach(['role_id','network_id','unit_id','location_id'] as $k)
            $rules[$k]=['required','integer','min:0'];
        $values=$request->validate($rules);
        $key=WorkContext::key((object)$values);
        $uid=$request->user()->id;
        $row=DB::transaction(function()use($uid,$key){
            $row=WorkContext::find(WorkContext::options($uid),$key);
            abort_unless($row,403,'O vínculo ou setor não está disponível.');
            $saved=DB::table('user_contexts')->where('user_id',$uid)->first();
            DB::table('user_contexts')->updateOrInsert(['user_id'=>$uid],[
                'network_id'=>$row->network_id ?: null,'unit_id'=>$row->unit_id ?: null,
                'selected_at'=>now(),'updated_at'=>now(),'created_at'=>$saved?->created_at ?? now(),
            ]);
            return $row;
        });
        $request->session()->regenerate(true);
        WorkContext::activate($request,$row);
        if (\App\Services\PharmacyNavigation::isActive($request->user())) {
            return \App\Services\PharmacyNavigation::redirect($request->user())
                ->with('success','Contexto atualizado para '.$row->role_name.'.');
        }
        return redirect()->route($request->user()->hasPermission('dashboard.view')?'dashboard':'context.index')
            ->with('success','Contexto atualizado para '.$row->role_name.'.');
    }
}
