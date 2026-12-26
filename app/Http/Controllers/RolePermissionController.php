<?php

namespace App\Http\Controllers;

use App\Models\{Network,Permission,Role,Unit};
use App\Services\{FunctionalPermissionCatalog as Catalog,RolePermissionAccess as Access,RolePermissionTemplate,WorkContext};
use Illuminate\Http\{RedirectResponse,Request};
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RolePermissionController extends Controller
{
    private function navigation(Request $request): array
    {
        $v=$request->validate(['q'=>'nullable|string|max:120','page'=>'nullable|integer|min:1|max:100000']);
        return array_filter(['q'=>trim($v['q']??''),'page'=>(int)($v['page']??1)],fn($v)=>$v!==''&&$v!==1);
    }
    private function backQuery(Request $request,Unit $unit): array
    {
        return ['network_id'=>$unit->network_id,'unit_id'=>$unit->id]+$this->navigation($request);
    }
    private function choices(Request $request): array
    {
        $user=$request->user();
        $units=Access::units($user)->orderBy('name')->get(['id','network_id','name','city','state']);
        $networks=Network::query()->where('active',true)
            ->when(!Access::global($user),fn($q)=>$q->whereIn('id',$units->pluck('network_id')->unique()))
            ->orderBy('name')->get(['id','name']);
        return [$networks,$units];
    }
    private function target(Request $request,bool $requireNetwork=false): Unit
    {
        $v=$request->validate(['unit_id'=>'required|integer|min:1',
            'network_id'=>($requireNetwork?'required':'nullable').'|integer|min:1']);
        $unit=Access::units($request->user())->with('network')->find($v['unit_id']);
        abort_unless($unit,403,'Unidade indisponível neste contexto.');
        abort_if(isset($v['network_id'])&&(int)$v['network_id']!==(int)$unit->network_id,403,'A unidade não pertence à rede informada.');
        return $unit;
    }
    public function index(Request $request): View|RedirectResponse
    {
        abort_unless($request->user()->hasPermission('roles.view'),403);
        if($request->filled('unit_id')){
            $unit=$this->target($request);
            return redirect()->route('roles.list',$this->backQuery($request,$unit));
        }
        $v=$request->validate(['network_id'=>'nullable|integer|min:1']);
        [$networks,$units]=$this->choices($request);
        $networkId=(int)($v['network_id']??0);
        if($networkId)abort_unless($networks->contains('id',$networkId),403);
        return view('roles.index',compact('networks','units','networkId'));
    }
    public function listing(Request $request): View
    {
        abort_unless($request->user()->hasPermission('roles.view'),403);
        $unit=$this->target($request,true);
        $nav=$this->navigation($request);
        $search=$nav['q']??'';
        $normalize=fn(string $s)=>Str::lower(Str::ascii($s));
        $roles=Role::query()->where('active',true)->where('slug','!=','vitallis-admin')
            ->where(fn($q)=>$q->where('scope_type','global')
                ->orWhere(fn($n)=>$n->where('scope_type','network')->where('network_id',$unit->network_id))
                ->orWhere(fn($u)=>$u->where('scope_type','unit')->where('network_id',$unit->network_id)->where('unit_id',$unit->id)))
            ->withCount('permissions')->get()
            ->filter(fn($r)=>Access::roleInUnit($r,$unit))
            ->filter(fn($r)=>$search===''||str_contains($normalize($r->name),$normalize($search)))
            ->sort(fn($a,$b)=>strcmp($normalize($a->name),$normalize($b->name))?:($a->id<=>$b->id))->values();
        $perPage=8;
        $page=min($nav['page']??1,max(1,(int)ceil($roles->count()/$perPage)));
        $roles=new LengthAwarePaginator($roles->forPage($page,$perPage)->values(),$roles->count(),$perPage,$page,
            ['path'=>route('roles.list'),'query'=>['network_id'=>$unit->network_id,'unit_id'=>$unit->id]+($search!==''?['q'=>$search]:[])]);
        return view('roles.list',compact('unit','roles','search'));
    }
    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('roles.manage'),403);
        [$networks,$units]=$this->choices($request);
        $target=$request->filled('unit_id')?$this->target($request):null;
        $networkId=$target?->network_id??$request->integer('network_id');
        if($networkId)abort_unless($networks->contains('id',(int)$networkId),403);
        $unitId=$target?->id;
        $user=$request->user();$canGlobal=Access::global($user);
        $networkChoices=$networks->filter(fn($n)=>Access::network($user,(int)$n->id))->pluck('id')->map(fn($id)=>(int)$id)->all();
        $permissions=Permission::query()->orderBy('slug')->get();
        $groups=Catalog::group($permissions);
        $returnUrl=$target?route('roles.list',$this->backQuery($request,$target)):route('roles.index',array_filter(['network_id'=>$networkId]));
        $roleTemplates=RolePermissionTemplate::options($user,'create');
        return view('roles.create',compact('networks','units','networkId','unitId','canGlobal','networkChoices','groups','returnUrl','roleTemplates'));
    }
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('roles.manage'),403);
        $v=$request->validate(['name'=>'required|string|max:255','slug'=>'nullable|string|max:255',
            'description'=>'nullable|string|max:255','scope_type'=>['required',Rule::in(['global','network','unit'])],
            'network_id'=>'nullable|integer|exists:networks,id','unit_id'=>'nullable|integer|exists:units,id',
            'permissions'=>'nullable|array','permissions.*'=>'integer|distinct|exists:permissions,id']);
        $scope=$v['scope_type'];$networkId=$scope==='global'?null:(isset($v['network_id'])?(int)$v['network_id']:null);
        $unitId=$scope==='unit'&&isset($v['unit_id'])?(int)$v['unit_id']:null;
        if($scope!=='global'&&!$networkId)return back()->withErrors(['network_id'=>'Selecione a rede.'])->withInput();
        if($scope==='unit'&&!$unitId)return back()->withErrors(['unit_id'=>'Selecione a unidade.'])->withInput();
        if($networkId)abort_unless(Network::whereKey($networkId)->where('active',true)->exists(),403);
        abort_unless(Access::createScope($request->user(),$scope,$networkId,$unitId),403,'Escopo não autorizado.');
        $ids=array_map('intval',$v['permissions']??[]);
        foreach(Permission::whereIn('id',$ids)->get(['slug']) as $p)abort_unless(Access::change($request->user(),$p->slug),403,'Permissão reservada.');
        $given=trim($v['slug']??'');$base=Str::slug($given!==''?$given:$v['name']);
        $slug=$given!==''?$base:match($scope){'global'=>$base,'network'=>$base.'-network-'.$networkId,'unit'=>$base.'-unit-'.$unitId};
        if($base===''||strlen($slug)>255||in_array($slug,['vitallis-admin','network-admin','unit-manager','pharmacy-pharmacist','pharmacy-assistant','pharmacy-manager'],true)
            ||Role::withTrashed()->where('slug',$slug)->exists())
            return back()->withErrors(['slug'=>'Identificador inválido, reservado ou já utilizado.'])->withInput();
        $role=DB::transaction(function()use($request,$v,$slug,$scope,$networkId,$unitId,$ids){
            $role=Role::create(['name'=>$v['name'],'slug'=>$slug,'description'=>$v['description']??null,
                'scope_type'=>$scope,'network_id'=>$networkId,'unit_id'=>$unitId,'system'=>false,'active'=>true]);
            $role->permissions()->sync($ids);
            $this->audit($request,$role,null,'create',['scope'=>$scope,'permissions'=>$ids]);
            return $role;
        });
        if($unitId)return redirect()->route('roles.edit',['role'=>$role->id,'network_id'=>$networkId,'unit_id'=>$unitId])->with('success','Função criada com sucesso.');
        return redirect()->route('roles.index',array_filter(['network_id'=>$networkId]))->with('success','Função criada com sucesso.');
    }
    private function authorizeRole(Request $request,Role $role,Unit $unit): void
    {
        abort_unless(Access::unit($request->user(),$unit)&&Access::roleInUnit($role,$unit),403,'Função indisponível nesta unidade.');
    }
    private function state(Role $role,Unit $unit): array
    {
        $permissions=Permission::query()->orderBy('id')->get();
        $defaults=$role->permissions()->orderBy('permissions.id')->pluck('permissions.id')->map(fn($id)=>(int)$id)->all();
        $overrides=DB::table('unit_permission_overrides')->where('unit_id',$unit->id)->where('role_id',$role->id)
            ->orderBy('permission_id')->get(['permission_id','allowed'])->keyBy('permission_id');
        return [$permissions,$defaults,$overrides];
    }
    private function revision(Request $request,Role $role,Unit $unit,array $state,string $mode): string
    {
        [$permissions,$defaults,$overrides]=$state;
        $u=$request->user();$work=WorkContext::current($u);
        return hash('sha256',json_encode([(int)$u->id,$work?->link_id,$work?->role_id,$work?->network_id,$work?->unit_id,$work?->location_id,
            (int)$unit->network_id,(int)$unit->id,(int)$role->id,$role->scope_type,$mode,
            $permissions->map(fn($p)=>[(int)$p->id,$p->slug])->all(),$defaults,
            $overrides->map(fn($p)=>(bool)$p->allowed)->all()],JSON_THROW_ON_ERROR));
    }
    public function edit(Request $request,Role $role): View
    {
        abort_unless($request->user()->hasPermission('roles.view'),403);
        $unit=$this->target($request);$this->authorizeRole($request,$role,$unit);
        $user=$request->user();
        $mode=$request->validate(['mode'=>'nullable|in:unit,defaults'])['mode']??'unit';
        $canDefaults=Access::defaults($user,$role,$unit);
        abort_if($mode==='defaults'&&!$canDefaults,403);
        $canSave=$mode==='defaults'?$canDefaults:$user->hasPermission('unit_permissions.manage');
        $state=$this->state($role,$unit);[$permissions,$defaultPermissionIds,$overrides]=$state;
        $groups=Catalog::group($permissions);
        $revision=$this->revision($request,$role,$unit,$state,$mode);
        $query=$this->backQuery($request,$unit);
        $returnUrl=route('roles.list',$query);
        $roleTemplates=$canSave?RolePermissionTemplate::options($user,$mode,$role,$unit):[];
        return view('roles.edit',compact('role','unit','mode','canSave','canDefaults','groups','defaultPermissionIds','overrides','revision','query','returnUrl','roleTemplates'));
    }
    private function audit(Request $request,Role $role,?Unit $unit,string $operation,array $changes): void
    {
        if(!$changes)return;
        DB::table('role_permission_events')->insert(['actor_id'=>$request->user()->id,
            'actor_role_id'=>WorkContext::current($request->user())?->role_id,'role_id'=>$role->id,
            'network_id'=>$unit?->network_id??$role->network_id,'unit_id'=>$unit?->id??$role->unit_id,
            'operation'=>$operation,'changes'=>json_encode($changes,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
    public function update(Request $request,Role $role): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('unit_permissions.manage'),403);
        $unit=$this->target($request);$this->authorizeRole($request,$role,$unit);
        $v=$request->validate(['revision'=>'required|string|size:64','permissions'=>'nullable|array','permissions.*'=>'required|in:inherit,allow,deny']);
        DB::transaction(function()use($request,$role,$unit,$v){
            $fresh=$role->fresh();abort_unless($fresh,403);$this->authorizeRole($request,$fresh,$unit);
            $state=$this->state($role,$unit);
            abort_unless(hash_equals($this->revision($request,$fresh,$unit,$state,'unit'),$v['revision']),409,'Configuração alterada. Reabra a tela antes de salvar.');
            [$permissions,,$overrides]=$state;$byId=$permissions->keyBy('id');$changes=[];
            foreach($v['permissions']??[] as $id=>$value){
                abort_unless(ctype_digit((string)$id)&&$byId->has((int)$id),422,'Permissão inválida.');
                $id=(int)$id;$existing=$overrides->get($id);
                $before=$existing===null?'inherit':($existing->allowed?'allow':'deny');
                if($before===$value)continue;
                abort_unless(Access::change($request->user(),$byId[$id]->slug),403,'Permissão reservada.');
                $where=['unit_id'=>$unit->id,'role_id'=>$role->id,'permission_id'=>$id];
                if($value==='inherit')DB::table('unit_permission_overrides')->where($where)->delete();
                elseif($existing)DB::table('unit_permission_overrides')->where($where)->update(['allowed'=>$value==='allow','updated_at'=>now()]);
                else DB::table('unit_permission_overrides')->insert($where+['allowed'=>$value==='allow','created_at'=>now(),'updated_at'=>now()]);
                $changes[$byId[$id]->slug]=['before'=>$before,'after'=>$value];
            }
            $this->audit($request,$role,$unit,'unit',$changes);
        });
        return redirect()->route('roles.edit',['role'=>$role->id]+$this->backQuery($request,$unit))->with('success','Permissões da função atualizadas para esta unidade.');
    }
    public function updateDefaults(Request $request,Role $role): RedirectResponse
    {
        $unit=$this->target($request);abort_unless(Access::defaults($request->user(),$role,$unit),403,'Padrão da função indisponível para este perfil.');
        $v=$request->validate(['revision'=>'required|string|size:64','permissions'=>'nullable|array','permissions.*'=>'integer|distinct|exists:permissions,id']);
        DB::transaction(function()use($request,$role,$unit,$v){
            $fresh=$role->fresh();abort_unless($fresh&&Access::defaults($request->user(),$fresh,$unit),403);
            $state=$this->state($role,$unit);
            abort_unless(hash_equals($this->revision($request,$fresh,$unit,$state,'defaults'),$v['revision']),409,'Configuração alterada. Reabra a tela antes de salvar.');
            [$permissions,$before]=$state;$requested=array_map('intval',$v['permissions']??[]);$after=[];$changes=[];
            foreach($permissions as $p){
                $id=(int)$p->id;$had=in_array($id,$before,true);$want=in_array($id,$requested,true);
                if(!Access::change($request->user(),$p->slug)){
                    abort_if($want&&!$had,403,'Permissão reservada.');
                    $want=$had;
                }
                if($want)$after[]=$id;
                if($want!==$had)$changes[$p->slug]=['before'=>$had,'after'=>$want];
            }
            if($changes)$role->permissions()->sync($after);
            $this->audit($request,$role,null,'defaults',$changes);
        });
        return redirect()->route('roles.edit',['role'=>$role->id,'mode'=>'defaults']+$this->backQuery($request,$unit))->with('success','Permissões padrão da função atualizadas.');
    }
}
