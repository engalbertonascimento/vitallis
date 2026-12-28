<?php
namespace App\Http\Middleware;

use App\Services\WorkContext;
use Closure;
use Illuminate\Http\Request;

final class ResolveWorkContext
{
    public function handle(Request $request,Closure $next)
    {
        $user=$request->user();
        if(!$user || $request->routeIs('logout','password.change','password.change.store')) return $next($request);
        $options=WorkContext::options($user->id);
        $request->attributes->set('work.options',$options);
        $key=$request->session()->get('work.key');
        $row=null;
        if($key!==null){
            $row=WorkContext::find($options,$key);
        } elseif($options){
            $unit=(int)$request->session()->get('active_unit_id');
            $matches=array_values(array_filter($options,fn($o)=>$o->unit_id===$unit));
            if($options[0]->slug==='vitallis-admin') $row=$options[0];
            elseif(count($matches)===1) $row=$matches[0];
        }
        if($row) WorkContext::activate($request,$row);
        if(!$row && $request->routeIs('pharmacy.*')) abort(403,'Farmácia indisponível no contexto ativo.');
        if(!$row && !$request->routeIs('context.index','context.update')){
            abort_if($request->expectsJson() || !$request->isMethod('GET'),403,'Selecione um contexto válido.');
            return redirect()->route('context.index');
        }
        if($row && $row->unit_id){
            if($request->routeIs('unit-settings.*')) abort_unless(in_array($row->slug,['network-admin','unit-manager'],true),403);
            $unit=$request->route('unit');
            if($unit!==null && $row->slug!=='network-admin')
                abort_unless((int)(is_object($unit)?$unit->id:$unit)===$row->unit_id,403);
        }
        // Redirect apenas em navegação HTML para a entrada ou Dashboard indisponível.
        // Todas as demais rotas e requisições de escrita conservam suas guardas.
        if ($row && $request->isMethod('GET') && !$request->expectsJson()
            && ($request->is('/') || ($request->routeIs('dashboard')
                && (\App\Services\PharmacyNavigation::isActive($user) || !$user->hasPermission('dashboard.view'))))) {
            $response=\App\Services\RoleHomePage::redirect($user);
        } else {
            $response=$next($request);
        }
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
