<?php

namespace App\Http\Controllers;

use App\Models\{Network, Role, Unit, User, Specialty, ProfessionalRegistration};
use App\Services\{UserPasswordService, ProfessionalCouncil};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const LIMITED_ROLES = ['doctor', 'nursing', 'reception', 'unit-manager', 'pharmacy-pharmacist', 'pharmacy-assistant', 'pharmacy-manager'];
    private const CONTRACT_TYPES = ['clt','pj','statutory','autonomous','temporary','internship','outsourced','other'];

    private function scope(Request $request): array
    {
        $actor = $request->user();
        if ($actor->isVitallisAdmin()) {
            return ['global' => true, 'networks' => [], 'units' => []];
        }
        $links = DB::table('role_user')
                ->where('role_user.id', request()->attributes->get('work.current')?->link_id)->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $actor->id)->where('role_user.active', true)
            ->where('roles.active', true)->whereNull('roles.deleted_at')
            ->get(['roles.slug', 'role_user.network_id', 'role_user.unit_id']);
        return [
            'global' => false,
            'networks' => $links->where('slug','network-admin')->whereNotNull('network_id')->whereNull('unit_id')->pluck('network_id')->map(fn($id) => (int)$id)->all(),
            'units' => $links->whereIn('slug',['unit-manager','network-admin'])->whereNotNull('unit_id')->pluck('unit_id')->map(fn($id) => (int)$id)->all(),
        ];
    }

    private function within(array $scope, ?int $network, ?int $unit): bool
    {
        return $scope['global'] || ($network !== null && in_array($network, $scope['networks'], true))
            || ($unit !== null && in_array($unit, $scope['units'], true));
    }

    private function mayAssign(array $scope, string $slug, ?int $network, ?int $unit): bool
    {
        if ($scope['global']) return true;
        if (! in_array($slug, self::LIMITED_ROLES, true)) return false;
        if ($slug === 'unit-manager' && ! in_array($network, $scope['networks'], true)) return false;
        return $this->within($scope, $network, $unit);
    }

    private function mayManage(Request $request, User $target): bool
    {
        $scope = $this->scope($request);
        if ($scope['global']) return true;
        // Dados de conta são compartilhados: todos os vínculos ativos precisam estar sob o escopo do gestor.
        $links = DB::table('role_user')->join('roles','roles.id','=','role_user.role_id')
            ->where('role_user.user_id',$target->id)->where('role_user.active',true)
            ->get(['roles.slug','role_user.network_id','role_user.unit_id']);
        return $links->isNotEmpty() && $links->every(fn($link) => $this->mayAssign(
            $scope, $link->slug, $link->network_id === null ? null : (int)$link->network_id,
            $link->unit_id === null ? null : (int)$link->unit_id
        )) && $target->professionalContracts()->get()->every(fn($c) =>
            $this->within($scope, (int)$c->network_id, $c->unit_id === null ? null : (int)$c->unit_id)
        );
    }

    private function formData(Request $request, ?User $user = null): array
    {
        $scope = $this->scope($request);
        $roles = Role::query()->where('active',true)->when(! $scope['global'], fn($q) => $q->whereIn('slug',self::LIMITED_ROLES))
            ->orderBy('name')->get(['id','name','slug','scope_type','network_id','unit_id']);
        $units = Unit::query()->where('active',true)->whereHas('network',fn($q)=>$q->where('active',true))
            ->when(! $scope['global'],fn($q)=>$q->where(fn($q)=>$q->whereIn('network_id',$scope['networks'])->orWhereIn('id',$scope['units'])))
            ->orderBy('name')->get(['id','name','network_id']);
        $networks = Network::query()->where('active',true)->when(! $scope['global'],fn($q)=>$q->whereIn('id',array_unique(array_merge($scope['networks'],$units->pluck('network_id')->all()))))
            ->orderBy('name')->get(['id','name']);
        $specialties = Specialty::query()->where('active',true)->orderBy('name')->get(['id','name']);
        $user?->load(['profile','professionalRegistrations.specialties','professionalContracts']);
        $links = $user ? DB::table('role_user')->where('user_id',$user->id)->where('active',true)->get(['role_id','network_id','unit_id'])->toArray() : [];
        return compact('user','roles','units','networks','specialties','links') + ['globalAdmin'=>$scope['global']];
    }

    public function index(Request $request)
    {
        $scope = $this->scope($request);
        $search = trim((string)$request->get('search'));
        $users = User::query()->when(! $scope['global'],function($query) use($scope) {
            $query->whereExists(fn($q)=>$q->selectRaw('1')->from('role_user')->whereColumn('role_user.user_id','users.id')
                ->where('active',true)->where(fn($q)=>$q->whereIn('network_id',$scope['networks'])->orWhereIn('unit_id',$scope['units'])))
                ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('role_user')->join('roles','roles.id','=','role_user.role_id')
                    ->whereColumn('role_user.user_id','users.id')->where('role_user.active',true)->where('roles.slug','vitallis-admin'));
        })->with(['roles'=>fn($q)=>$q->wherePivot('active',true)->when(! $scope['global'],fn($q)=>$q->where(fn($q)=>$q->whereIn('role_user.network_id',$scope['networks'])->orWhereIn('role_user.unit_id',$scope['units'])))])
            ->when($search !== '',fn($q)=>$q->where(fn($q)=>$q->where('name','like',"%{$search}%")->orWhere('email','like',"%{$search}%")))
            ->orderBy('name')->orderBy('users.id')
            ->paginate(max(1, min(30, $request->integer('por_pagina', 6))))->withQueryString();

        // Os vínculos já foram filtrados conforme o escopo de quem consulta.
        $visibleRoles = $users->getCollection()->flatMap(fn ($user) => $user->roles->all());
        $unitNames = Unit::query()->whereIn('id', $visibleRoles->pluck('pivot.unit_id')->filter()->unique())
            ->pluck('name', 'id');
        $networkNames = Network::query()->whereIn('id', $visibleRoles->pluck('pivot.network_id')->filter()->unique())
            ->pluck('name', 'id');
        $manageable = $users->getCollection()->mapWithKeys(fn($u)=>[$u->id=>$this->mayManage($request,$u)]);
        return view('users.index',compact('users','search','manageable','unitNames','networkNames'));
    }

    public function create(Request $request)
    {
        return view('users.create',$this->formData($request));
    }

    public function edit(Request $request, User $user)
    {
        abort_unless($this->mayManage($request,$user),403);
        return view('users.edit',$this->formData($request,$user));
    }

    private function context(array $scope, ?int $network, ?int $unit, string $field): void
    {
        if ($network === null || ! Network::whereKey($network)->where('active',true)->exists() ||
            ($unit !== null && ! Unit::whereKey($unit)->where('network_id',$network)->where('active',true)->exists())) {
            throw ValidationException::withMessages([$field=>'Selecione uma rede ativa e uma unidade pertencente a ela.']);
        }
        abort_unless($this->within($scope,$network,$unit),403,'Contexto fora do escopo administrativo.');
    }

    private function validated(Request $request, ?User $user): array
    {
        // Ignorar apenas linhas novas em branco, mantendo IDs e dados parciais.
        $filled = static function ($row) {
            if (!is_array($row)) return true;
            foreach ($row as $key => $value) {
                if ($key === 'active' || ($key === 'is_primary' && !$value)) continue;
                if (is_array($value) ? count($value) > 0 : trim((string)$value) !== '') return true;
            }
            return false;
        };
        foreach (['links','registrations','contracts'] as $group) {
            $rows = $request->input($group);
            if (!is_array($rows)) continue;
            if ($group === 'registrations') {
                foreach ($rows as $i => $row) {
                    if (is_array($row) && is_array($row['specialties'] ?? null)) {
                        $rows[$i]['specialties'] = array_values(array_filter($row['specialties'], $filled));
                    }
                }
            }
            $request->merge([$group => array_values(array_filter($rows, $filled))]);
        }
        $profile = $request->input('profile',[]);
        if (is_array($profile)) {
            foreach (['cpf','postal_code'] as $key) {
                if (isset($profile[$key]) && is_string($profile[$key])) $profile[$key] = preg_replace('/\D/','',$profile[$key]) ?: null;
            }
            $request->merge(['profile'=>$profile]);
        }
        $unique = Rule::unique('user_profiles','cpf');
        if ($user) $unique->ignore($user->id,'user_id');
        $rules = [
            'name'=>'required|string|max:255','email'=>['required','email','max:255',Rule::unique('users','email')->ignore($user?->id)],
            'profile'=>'sometimes|array:social_name,cpf,rg,birth_date,sex,phone,mobile_phone,postal_code,street,number,complement,district,city,state',
            'profile.cpf'=>['nullable','digits:11',$unique],
            'profile.birth_date'=>'nullable|date_format:Y-m-d|before_or_equal:today',
            'profile.postal_code'=>'nullable|digits:8',
            'links'=>'required|array|min:1|max:50','links.*'=>'array:role_id,network_id,unit_id',
            'links.*.role_id'=>'required|integer','links.*.network_id'=>'nullable|integer','links.*.unit_id'=>'nullable|integer',
            'registrations'=>'sometimes|array|max:25','registrations.*'=>'array:id,council,registration_number,registration_state,professional_category,issued_at,expires_at,notes,active,specialties',
            'registrations.*.id'=>'nullable|integer|distinct','registrations.*.council'=>'required|string|max:30',
            'registrations.*.registration_number'=>'required|string|max:50',
            'registrations.*.registration_state'=>'required|regex:/^[A-Z]{2}$/',
            'registrations.*.professional_category'=>'nullable|string|max:100',
            'registrations.*.issued_at'=>'nullable|date_format:Y-m-d','registrations.*.expires_at'=>'nullable|date_format:Y-m-d',
            'registrations.*.notes'=>'nullable|string|max:3000','registrations.*.active'=>'required|boolean',
            'registrations.*.specialties'=>'sometimes|array|max:30','registrations.*.specialties.*'=>'array:id,specialty_id,rqe,is_primary,registered_at,notes,active',
            'registrations.*.specialties.*.id'=>'nullable|integer',
            'registrations.*.specialties.*.specialty_id'=>'required|integer',
            'registrations.*.specialties.*.rqe'=>'nullable|string|max:30',
            'registrations.*.specialties.*.is_primary'=>'required|boolean',
            'registrations.*.specialties.*.registered_at'=>'nullable|date_format:Y-m-d',
            'registrations.*.specialties.*.notes'=>'nullable|string|max:3000',
            'registrations.*.specialties.*.active'=>'required|boolean',
            'contracts'=>'sometimes|array|max:50','contracts.*'=>'array:id,network_id,unit_id,contract_type,employee_number,job_title,cbo,cnpj,legal_name,starts_at,ends_at,notes,active',
            'contracts.*.id'=>'nullable|integer|distinct','contracts.*.network_id'=>'required|integer','contracts.*.unit_id'=>'nullable|integer',
            'contracts.*.contract_type'=>['required',Rule::in(self::CONTRACT_TYPES)],
            'contracts.*.employee_number'=>'nullable|string|max:50','contracts.*.job_title'=>'nullable|string|max:150',
            'contracts.*.cbo'=>'nullable|digits:6','contracts.*.cnpj'=>'nullable|regex:/^[A-Z0-9]{12}[0-9]{2}$/',
            'contracts.*.legal_name'=>'nullable|string|max:255','contracts.*.starts_at'=>'nullable|date_format:Y-m-d',
            'contracts.*.ends_at'=>'nullable|date_format:Y-m-d','contracts.*.notes'=>'nullable|string|max:3000','contracts.*.active'=>'required|boolean',
        ];
        foreach (['social_name'=>255,'rg'=>30,'sex'=>30,'phone'=>20,'mobile_phone'=>20,'street'=>255,'number'=>20,'complement'=>255,'district'=>100,'city'=>100,'state'=>2] as $key=>$max) {
            $rules['profile.'.$key]='nullable|string|max:'.$max;
        }
        if (! $user) {
            $rules['password_mode']='required|in:automatic,manual';
            $rules['password']='required_if:password_mode,manual|nullable|string|min:12|max:72|confirmed';
        }
        $data=$request->validate($rules, [
            'name.required'=>'Informe o nome completo.',
            'email.required'=>'Informe o e-mail de acesso.',
            'email.email'=>'Digite um e-mail válido, como nome@exemplo.com.',
            'email.unique'=>'Outra conta já usa este e-mail. Informe um e-mail diferente.',
            'profile.cpf.unique'=>'Este CPF já está cadastrado. Confira o número ou procure o cadastro existente.',
            'profile.cpf.digits'=>'Informe os 11 números do CPF.',
            'profile.postal_code.digits'=>'Informe os 8 números do CEP.',
            'profile.birth_date.before_or_equal'=>'O nascimento não pode ser uma data futura.',
            'links.required'=>'Adicione pelo menos um vínculo de acesso.',
            'links.*.role_id.required'=>'Escolha a função deste vínculo.',
            'registrations.*.council.required'=>'Informe o conselho profissional.',
            'registrations.*.registration_number.required'=>'Informe o número do registro.',
            'registrations.*.registration_state.required'=>'Selecione o estado do registro.',
            'contracts.*.network_id.required'=>'Escolha a rede do contrato.',
            'contracts.*.contract_type.required'=>'Escolha o tipo de contratação.',
            'password.required_if'=>'Informe a senha temporária ou escolha a geração automática.',
            'confirmed'=>'Digite a mesma senha nos dois campos.',
            'date_format'=>'Informe uma data válida.',
            'max.string'=>'Use no máximo :max caracteres neste campo.',
            'max.array'=>'Mantenha no máximo :max itens neste grupo.',
            'required'=>'Preencha o campo indicado.',
            'in'=>'Escolha uma das opções disponíveis.',
            'regex'=>'Confira o formato do campo indicado.',
            'integer'=>'Escolha uma opção válida na lista.',
        ]);
        $scope=$this->scope($request);
        $seen=[]; $slugs=[];
        foreach($data['links'] as $i=>&$link){
            $role=Role::whereKey($link['role_id'])->where('active',true)->first();
            if (! $role) throw ValidationException::withMessages(["links.$i.role_id"=>'Função inválida ou inativa.']);
            $network=isset($link['network_id'])?(int)$link['network_id']:null;
            $unit=isset($link['unit_id'])?(int)$link['unit_id']:null;
            if ($role->slug==='vitallis-admin'){
                abort_unless($scope['global'],403);
                $network=$unit=null;
            } else {
                $this->context($scope,$network,$unit,"links.$i.network_id");
                abort_unless($this->mayAssign($scope,$role->slug,$network,$unit),403,'Função fora do escopo.');
                if (($role->scope_type==='network' && (int)$role->network_id!==$network) ||
                    ($role->scope_type==='unit' && ((int)$role->network_id!==$network || (int)$role->unit_id!==$unit)) ||
                    ($role->slug==='unit-manager' && $unit===null)){
                    throw ValidationException::withMessages(["links.$i.role_id"=>'Confira se a função escolhida pode atuar nessa rede e unidade.']);
                }
            }
            $key=$role->id.':'.$network.':'.$unit;
            if(isset($seen[$key])) throw ValidationException::withMessages(["links.$i.role_id"=>'Este vínculo já foi incluído. Remova a repetição.']);
            $seen[$key]=true; $slugs[]=$role->slug;
            $link=['role_id'=>$role->id,'network_id'=>$network,'unit_id'=>$unit];
        }
        unset($link);
        if ($user && $user->id===$request->user()->id && $user->isVitallisAdmin() && !in_array('vitallis-admin',$slugs,true)) {
            throw ValidationException::withMessages(['links'=>'Você não pode remover seu próprio acesso global.']);
        }
        $councils=[]; $registrationKeys=[];
        foreach($data['registrations']??[] as $i=>$reg){
            $reg['council']=ProfessionalCouncil::normalize($reg['council']);
            $previous = $user && !empty($reg['id'])
                ? $user->professionalRegistrations()->whereKey($reg['id'])->value('council') : null;
            if (!ProfessionalCouncil::accepts($reg['council'],$previous)) {
                throw ValidationException::withMessages(["registrations.$i.council"=>'Selecione um conselho profissional da lista.']);
            }
            $reg['registration_number']=strtoupper(trim($reg['registration_number']));
            $key=$reg['council'].':'.$reg['registration_number'].':'.$reg['registration_state'];
            if(isset($registrationKeys[$key])) throw ValidationException::withMessages(["registrations.$i.registration_number"=>'Registro duplicado.']);
            $registrationKeys[$key]=true;
            $existing=ProfessionalRegistration::withTrashed()->where('council',$reg['council'])->where('registration_number',$reg['registration_number'])->where('registration_state',$reg['registration_state'])->first();
            if($existing && (int)$existing->id!==(int)($reg['id']??0)) throw ValidationException::withMessages(["registrations.$i.registration_number"=>'Registro já cadastrado.']);
            if($reg['active']) $councils[]=$reg['council'];
            if(!empty($reg['issued_at']) && !empty($reg['expires_at']) && $reg['expires_at']<$reg['issued_at']) throw ValidationException::withMessages(["registrations.$i.expires_at"=>'Validade anterior à emissão.']);
            $primary=0; $specialtyIds=[];
            foreach($reg['specialties']??[] as $j=>$spec){
                if(isset($specialtyIds[$spec['specialty_id']]) || ! Specialty::whereKey($spec['specialty_id'])->where('active',true)->exists()) throw ValidationException::withMessages(["registrations.$i.specialties.$j.specialty_id"=>'Especialidade inválida ou duplicada.']);
                $specialtyIds[$spec['specialty_id']]=true;
                if($spec['active'] && $spec['is_primary']) $primary++;
            }
            if($primary>1) throw ValidationException::withMessages(["registrations.$i.specialties"=>'Selecione apenas uma especialidade principal ativa por registro.']);
            $data['registrations'][$i]=$reg;
        }
        // Exigências cadastrais para novos vínculos profissionais. Legados serão regularizados ao editar.
        foreach(['doctor'=>'CRM','nursing'=>'COREN'] as $slug=>$council){
            if(in_array($slug,$slugs,true) && !in_array($council,$councils,true)) throw ValidationException::withMessages(['registrations'=>"A função selecionada exige um registro ativo $council."]);
        }
        foreach($data['contracts']??[] as $i=>$contract){
            $this->context($scope,(int)$contract['network_id'],isset($contract['unit_id'])?(int)$contract['unit_id']:null,"contracts.$i.network_id");
            if($contract['contract_type']==='pj' && (empty($contract['cnpj']) || empty($contract['legal_name']))) throw ValidationException::withMessages(["contracts.$i.cnpj"=>'Informe CNPJ e razão social para contratação PJ.']);
            if(!empty($contract['starts_at']) && !empty($contract['ends_at']) && $contract['ends_at']<$contract['starts_at']) throw ValidationException::withMessages(["contracts.$i.ends_at"=>'Encerramento anterior ao início.']);
        }
        return $data;
    }

    private function persist(User $user,array $data): void
    {
        $user->profile()->updateOrCreate([], $data['profile']??[]);
        $existing=DB::table('role_user')->where('user_id',$user->id)->where('active',true)->get();
        $keep=[];
        foreach($data['links'] as $link){
            $same=$existing->first(fn($r)=>(int)$r->role_id===(int)$link['role_id'] && (string)$r->network_id===(string)$link['network_id'] && (string)$r->unit_id===(string)$link['unit_id']);
            $keep[]=$same?->id ?? DB::table('role_user')->insertGetId($link+['user_id'=>$user->id,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
        DB::table('role_user')->where('user_id',$user->id)->where('active',true)->whereNotIn('id',$keep)->update(['active'=>false,'updated_at'=>now()]);
        $keep=[];
        foreach($data['registrations']??[] as $reg){
            $id=$reg['id']??null; $specs=$reg['specialties']??[];
            unset($reg['id'],$reg['specialties']);
            $model=$id ? $user->professionalRegistrations()->findOrFail($id) : $user->professionalRegistrations()->make();
            $model->fill($reg)->save(); $keep[]=$model->id;
            $specKeep=[];
            foreach($specs as $spec){
                $sid=$spec['id']??null; unset($spec['id']);
                $item=$sid ? $model->specialties()->findOrFail($sid) : $model->specialties()->withTrashed()->firstOrNew(['specialty_id'=>$spec['specialty_id']]);
                if($item->trashed()) $item->restore();
                $item->fill($spec)->save(); $specKeep[]=$item->id;
            }
            $model->specialties()->whereNotIn('id',$specKeep)->update(['active'=>false,'is_primary'=>false]);
        }
        $user->professionalRegistrations()->whereNotIn('id',$keep)->update(['active'=>false]);
        $keep=[];
        foreach($data['contracts']??[] as $contract){
            $id=$contract['id']??null; unset($contract['id']);
            $model=$id ? $user->professionalContracts()->findOrFail($id) : $user->professionalContracts()->make();
            $model->fill($contract)->save(); $keep[]=$model->id;
        }
        $user->professionalContracts()->whereNotIn('id',$keep)->update(['active'=>false]);
    }

    public function store(Request $request, UserPasswordService $passwords)
    {
        $data=$this->validated($request,null);
        [$user,$password]=DB::transaction(function()use($data,$passwords){
            $user=new User(['name'=>$data['name'],'email'=>$data['email'],'active'=>true]);
            $password=$data['password_mode']==='automatic'?$passwords->candidate($user):$data['password'];
            if(strlen($password)>72) throw ValidationException::withMessages(['password'=>'Escolha uma senha mais curta.']);
            $user->forceFill(['password'=>$password,'must_change_password'=>true,'temporary_password_expires_at'=>now()->addHours(24)])->save();
            $this->persist($user,$data);
            return [$user,$password];
        });
        return response()->view('users.temporary-password',compact('user','password'))->header('Cache-Control','no-store');
    }

    public function update(Request $request,User $user)
    {
        abort_unless($this->mayManage($request,$user),403);
        DB::transaction(function()use($request,$user){
            $user=User::lockForUpdate()->findOrFail($user->id);
            abort_unless($this->mayManage($request,$user),403);
            $data=$this->validated($request,$user);
            $user->update(['name'=>$data['name'],'email'=>$data['email']]);
            $this->persist($user,$data);
        });
        return redirect()->route('users.index')->with('success','Usuário atualizado com sucesso.');
    }

    public function toggleStatus(Request $request,User $user)
    {
        abort_unless($this->mayManage($request,$user),403);
        if ($user->id===$request->user()->id) return back()->withErrors(['user'=>'Você não pode desativar seu próprio usuário.']);
        $user->update(['active'=>!$user->active]);
        return redirect()->route('users.index')->with('success','Situação atualizada.');
    }

    public function resetPassword(Request $request,User $user,UserPasswordService $passwords)
    {
        abort_unless($request->user()->isVitallisAdmin() && $user->id!==$request->user()->id,403);
        $data=$request->validate(['reason'=>'required|string|min:5|max:1000','password_mode'=>'required|in:automatic,manual','password'=>'required_if:password_mode,manual|nullable|string|min:12|max:72|confirmed']);
        [$user,$password]=DB::transaction(function()use($request,$user,$data,$passwords){
            $user=User::lockForUpdate()->findOrFail($user->id);
            $password=$data['password_mode']==='automatic'?$passwords->candidate($user):$data['password'];
            if(strlen($password)>72) throw ValidationException::withMessages(['password'=>'Escolha uma senha mais curta.']);
            $passwords->replace($user,$password,true);
            $user->passwordResetLogs()->create(['reset_by_user_id'=>$request->user()->id,'reason'=>$data['reason'],'reset_method'=>$data['password_mode'],'ip_address'=>$request->ip(),'user_agent'=>substr((string)$request->userAgent(),0,1000),'temporary_password_expires_at'=>$user->temporary_password_expires_at]);
            return [$user,$password];
        });
        return response()->view('users.temporary-password',compact('user','password'))->header('Cache-Control','no-store');
    }
}
