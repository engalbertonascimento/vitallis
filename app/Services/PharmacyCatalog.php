<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

final class PharmacyCatalog {
    public const KINDS=[
        'principios-ativos'=>'Princípios ativos',
        'fabricantes'=>'Fabricantes',
        'fornecedores'=>'Fornecedores',
        'categorias'=>'Categorias',
        'classes-terapeuticas'=>'Classes terapêuticas',
        'unidades-de-medida'=>'Unidades de medida',
        'formas-farmaceuticas'=>'Formas farmacêuticas',
        'vias-de-administracao'=>'Vias de administração',
        'frequencias'=>'Frequências de dosagem',
    ];
    public const STATUS=['active'=>'Ativo','inactive'=>'Inativo','pending'=>'Aguardando validação'];
    public static function scope(User $u,string $kind): object {
        abort_unless(isset(self::KINDS[$kind]),404);
        abort_unless(PharmacyAccess::allows($u,'pharmacy.view') && PharmacyAccess::allows($u,'pharmacy.catalog.view'),403);
        return WorkContext::current($u);
    }
    public static function writePermission(string $kind): string {
        return match($kind) {
            'fabricantes'=>'pharmacy.manufacturers.manage',
            'fornecedores'=>'pharmacy.suppliers.manage',
            default=>'pharmacy.catalog.technical.manage',
        };
    }
    public static function statusPermission(string $kind): string {
        return $kind==='fabricantes'?'pharmacy.manufacturers.validate':self::writePermission($kind);
    }
    public static function canEdit(User $u,string $kind,?object $row=null): bool {
        if($kind==='fabricantes' && $row && PharmacyAccess::allows($u,'pharmacy.manufacturers.validate')) return true;
        return PharmacyAccess::allows($u,self::writePermission($kind))
            && ($kind!=='fabricantes'||!$row||$row->status==='pending');
    }
    private static function query(object $ctx,string $kind) {
        return DB::table('catalog_reference_entries')->where('network_id',$ctx->network_id)->where('kind',$kind);
    }
    private static function key(string $s): string { return Str::lower(Str::ascii(preg_replace('/\s+/u',' ',trim($s)))); }
    public static function listing(User $u,string $kind,string $search='',string $status='') {
        $ctx=self::scope($u,$kind);
        $q=self::query($ctx,$kind);
        $search=self::key(mb_substr($search,0,180));
        if ($search!=='') {
            $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
            $q->where(function($sub)use($like){
                $sub->whereRaw("name_key LIKE ? ESCAPE '!'",[$like])
                    ->orWhereRaw("lower(code) LIKE ? ESCAPE '!'",[$like])
                    ->orWhereRaw("identifier_key LIKE ? ESCAPE '!'",[$like]);
            });
        }
        if(isset(self::STATUS[$status])) $q->where('status',$status);
        return $q->orderBy('name_key')->orderBy('id')->paginate(8)->withQueryString();
    }
    private static function find(object $ctx,string $kind,int $id): object {
        $row=self::query($ctx,$kind)->where('id',$id)->first();
        abort_unless($row,404);
        return $row;
    }
    public static function get(User $u,string $kind,int $id): object {return self::find(self::scope($u,$kind),$kind,$id);}
    private static function fields(string $kind,array $input): array {
        $rules=['name'=>'required|string|max:180','code'=>'nullable|string|max:40','description'=>'nullable|string|max:2000'];
        if(in_array($kind,['fabricantes','fornecedores'],true)) $rules['identifier']='nullable|string|max:50';
        if($kind==='fornecedores') $rules+=['email'=>'nullable|email|max:180','phone'=>'nullable|string|max:40'];
        if($kind==='unidades-de-medida') $rules['code']='required|string|max:40';
        $v=Validator::make($input,$rules,[],['name'=>'nome','code'=>'código ou sigla','identifier'=>'identificação','description'=>'descrição','email'=>'e-mail','phone'=>'telefone'])->validate();
        $data=[];
        foreach(array_keys($rules) as $k) $data[$k]=isset($v[$k])&&trim($v[$k])!==''?trim($v[$k]):null;
        if(!$data['name']||self::key($data['name'])==='') throw ValidationException::withMessages(['name'=>'Informe um nome válido.']);
        $data['name_key']=self::key($data['name']);
        if(isset($rules['identifier'])) $data['identifier_key']=$data['identifier']?self::key($data['identifier']):null;
        return $data;
    }
    private static function clean(object $row): array {
        return array_intersect_key((array)$row,array_flip(['name','code','identifier','email','phone','description','status','version']));
    }
    private static function audit(User $u,object $ctx,string $action,?object $before,object $after): void {
        DB::table('catalog_reference_events')->insert([
            'entry_id'=>$after->id,'network_id'=>$ctx->network_id,'unit_id'=>$ctx->unit_id,
            'role_id'=>$ctx->role_id,'actor_id'=>$u->id,'action'=>$action,
            'before'=>$before?json_encode(self::clean($before),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,
            'after'=>json_encode(self::clean($after),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>now(),
        ]);
    }
    private static function transaction(callable $cb) {
        try { return DB::transaction($cb); }
        catch(QueryException $e) {
            if(str_contains($e->getMessage(),'UNIQUE constraint failed') && str_contains($e->getMessage(),'catalog_reference_entries'))
                throw ValidationException::withMessages(['name'=>'Já existe um cadastro com esse nome ou identificação nesta rede.']);
            throw $e;
        }
    }
    public static function create(User $u,string $kind,array $input): int {
        $ctx=self::scope($u,$kind);
        abort_unless(self::canEdit($u,$kind),403);
        $data=self::fields($kind,$input);
        return self::transaction(function()use($u,$ctx,$kind,$data){
            $id=DB::table('catalog_reference_entries')->insertGetId($data+[
                'network_id'=>$ctx->network_id,'kind'=>$kind,'status'=>$kind==='fabricantes'?'pending':'active',
                'created_by'=>$u->id,'updated_by'=>$u->id,'version'=>1,'created_at'=>now(),'updated_at'=>now()
            ]);
            self::audit($u,$ctx,'created',null,self::find($ctx,$kind,$id));
            return $id;
        });
    }
    public static function update(User $u,string $kind,int $id,int $version,array $input): void {
        $ctx=self::scope($u,$kind);
        self::transaction(function()use($u,$ctx,$kind,$id,$version,$input){
            $before=self::find($ctx,$kind,$id);
            abort_unless(self::canEdit($u,$kind,$before),403);
            abort_unless((int)$before->version===$version,409,'Cadastro alterado. Reabra a página.');
            $data=self::fields($kind,$input);
            if(!array_diff_assoc($data,array_intersect_key((array)$before,$data))) return;
            self::write($u,$ctx,$kind,$before,$data,'edited');
        });
    }
    private static function write(User $u,object $ctx,string $kind,object $before,array $data,string $event): void {
        $count=self::query($ctx,$kind)->where('id',$before->id)->where('version',$before->version)
            ->update($data+['version'=>$before->version+1,'updated_by'=>$u->id,'updated_at'=>now()]);
        abort_unless($count===1,409,'Cadastro alterado. Reabra a página.');
        self::audit($u,$ctx,$event,$before,self::find($ctx,$kind,$before->id));
    }
    public static function changeStatus(User $u,string $kind,int $id,int $version,string $status): void {
        $ctx=self::scope($u,$kind);
        abort_unless(PharmacyAccess::allows($u,self::statusPermission($kind)),403);
        abort_unless(in_array($status,['active','inactive'],true),422);
        self::transaction(function()use($u,$ctx,$kind,$id,$version,$status){
            $before=self::find($ctx,$kind,$id);
            abort_unless((int)$before->version===$version,409,'Cadastro alterado. Reabra a página.');
            if($before->status===$status)return;
            self::write($u,$ctx,$kind,$before,['status'=>$status],$status==='inactive'?'inactivated':($before->status==='pending'?'validated':'activated'));
        });
    }
    public static function history(User $u,string $kind,int $id) {
        $ctx=self::scope($u,$kind); self::find($ctx,$kind,$id);
        return DB::table('catalog_reference_events as e')->leftJoin('users as u','u.id','=','e.actor_id')->leftJoin('roles as r','r.id','=','e.role_id')->leftJoin('units as un','un.id','=','e.unit_id')
            ->where('e.network_id',$ctx->network_id)->where('e.entry_id',$id)->orderByDesc('e.id')
            ->select('e.*','u.name as actor_name','r.name as role_name','un.name as unit_name')->paginate(8);
    }
}
