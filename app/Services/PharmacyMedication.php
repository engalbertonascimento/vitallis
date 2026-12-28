<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Validator,Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

final class PharmacyMedication {
    public const TABS=['identificacao'=>'Identificação','configuracoes'=>'Configurações','composicao'=>'Composição','prescricao'=>'Prescrição','seguranca'=>'Segurança','estoque'=>'Estoque','fabricantes'=>'Fabricantes','associados'=>'Produtos associados','fiscal'=>'Fiscal','historico'=>'Histórico'];
    public const EDITABLE_TABS=['identificacao','configuracoes','composicao','prescricao','seguranca','estoque','fabricantes','associados','fiscal'];
    public const STATUS=['draft'=>'Rascunho','submitted'=>'Aguardando validação','active'=>'Ativo','inactive'=>'Inativo'];
    public const FLAGS=['standardized'=>'Padronizado','prescribable'=>'Habilitar para futura prescrição','requires_prescription'=>'Exige prescrição','lot_control'=>'Controle de lote','expiry_control'=>'Controle de validade','fractionable'=>'Permite fracionamento','patient_required'=>'Exige vínculo com paciente','high_alert'=>'Alta vigilância','antimicrobial'=>'Antimicrobiano','controlled'=>'Controle especial','manufacturer_required'=>'Exige fabricante identificado','sector_dispensing'=>'Permite dispensação por setor'];
    public const CONTROL=['A1','A2','A3','B1','B2','C1','C2','C3','C4','C5','Outra'];
    public const ID_REFS=['category_id'=>'categorias','class_id'=>'classes-terapeuticas','form_id'=>'formas-farmaceuticas','measure_id'=>'unidades-de-medida'];
    private const ADMIN_IDENTITY=['code'];
    public const SLOTS=['ingredient'=>'principios-ativos','manufacturer'=>'fabricantes','route'=>'vias-de-administracao','frequency'=>'frequencias'];
    public static function allowed(User $u,string $p): bool {return PharmacyAccess::allows($u,'pharmacy.'.$p);}
    public static function scope(User $u): object {
        abort_unless(self::allowed($u,'view')&&self::allowed($u,'medications.view'),403);
        return WorkContext::current($u);
    }
    private static function key(string $s): string {return Str::lower(Str::ascii(preg_replace('/\s+/u',' ',trim($s))));}
    private static function q(object $c){return DB::table('pharmacy_medications')->where('network_id',$c->network_id);}
    private static function row(object $c,int $id): object {$r=self::q($c)->where('id',$id)->first();abort_unless($r,404);return $r;}
    public static function get(User $u,int $id): object {return self::row(self::scope($u),$id);}
    // As permissões da aba são cumulativas com as regras técnicas e de contexto.
    public static function canViewTab(User $u,string $tab): bool {
        if(!isset(self::TABS[$tab])||!self::allowed($u,'view')||!self::allowed($u,'medications.view')
            ||!PharmacyAccess::allows($u,FunctionalPermissionCatalog::medicationSlug($tab,'view')))return false;
        return $tab!=='estoque'||self::allowed($u,'stock.view')||self::allowed($u,'stock.parameters.manage')||self::allowed($u,'stock.parameters.propose');
    }
    private static function tabWrite(User $u,string $tab): bool {
        return in_array($tab,self::EDITABLE_TABS,true)&&self::canViewTab($u,$tab)&&PharmacyAccess::allows($u,FunctionalPermissionCatalog::medicationSlug($tab,'edit'));
    }
    public static function canCreate(User $u): bool {return self::tabWrite($u,'identificacao')&&self::allowed($u,'catalog.view')&&(self::allowed($u,'medications.draft')||self::allowed($u,'medications.manage'));}
    public static function canEdit(User $u,object $r,string $tab): bool {
        if(!self::tabWrite($u,$tab))return false;
        if($tab==='estoque')return self::allowed($u,'stock.parameters.manage')||self::allowed($u,'stock.parameters.propose');
        $manage=self::allowed($u,'medications.manage');
        if($r->status==='active'&&(!$manage||!PharmacyApprovalQueue::available($u)))return false;
        if(!in_array($r->status,['draft','submitted','active'],true)||($r->status==='submitted'&&!$manage))return false;
        if(in_array($tab,['identificacao','composicao','fabricantes'],true))return self::allowed($u,'catalog.view')&&($manage||self::allowed($u,'medications.draft'));
        if(!$manage)return false;
        return match($tab){
            'configuracoes'=>self::allowed($u,'controlled.manage'),
            'prescricao'=>self::allowed($u,'prescribing.configure')&&self::allowed($u,'catalog.view'),
            'seguranca'=>self::allowed($u,'safety.configure'),
            'associados','fiscal'=>true,
            default=>false,
        };
    }
    public static function listing(User $u,string $search='',string $status='',int $perPage=8){
        $c=self::scope($u);$q=self::q($c);
        if($search!==''){
            $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],self::key($search)).'%';
            $q->where(fn($s)=>$s->whereRaw("name_key LIKE ? ESCAPE '!'",[$like])->orWhereRaw("code_key LIKE ? ESCAPE '!'",[$like])->orWhereRaw("lower(trade_name) LIKE ? ESCAPE '!'",[$like]));
        }
        if(isset(self::STATUS[$status]))$q->where('status',$status);
        return $q->orderBy('name_key')->orderBy('id')->paginate(max(3,min(20,$perPage)))->withQueryString();
    }
    private static function ref(object $c,string $kind,int $id,string $field): object {
        $r=DB::table('catalog_reference_entries')->where('network_id',$c->network_id)->where('kind',$kind)->where('id',$id)->where('status','active')->first();
        if(!$r)self::invalid($field,'Selecione um cadastro ativo da rede e do tipo correto.');
        return $r;
    }
    private static function invalid(string $field,string $message): never {throw ValidationException::withMessages([$field=>$message]);}
    private static function validate(array $input,array $rules): array {return Validator::make($input,$rules)->validate();}
    private static function json(mixed $data): string {return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
    public static function decode(?string $data): array {return $data?json_decode($data,true,512,JSON_THROW_ON_ERROR):[];}
    private static function identity(object $c,array $input): array {
        $rules=['name'=>'required|string|max:180','trade_name'=>'nullable|string|max:180','code'=>'required|string|max:60','external_code'=>'nullable|string|max:80','presentation'=>'nullable|string|max:180','pack_quantity'=>'nullable|numeric|gt:0|max:999999999|decimal:0,6'];
        foreach(self::ID_REFS as $field=>$kind)$rules[$field]='nullable|integer|min:1';
        $v=self::validate($input,$rules);$out=[];
        foreach($rules as $field=>$rule){$x=$v[$field]??null;$out[$field]=is_string($x)?(trim($x)===''?null:trim($x)):$x;}
        foreach(self::ID_REFS as $field=>$kind)if($out[$field])self::ref($c,$kind,(int)$out[$field],$field);
        if(!$out['name']||!$out['code'])self::invalid('name','Nome e código são obrigatórios.');
        $out['name_key']=self::key($out['name']);$out['code_key']=self::key($out['code']);
        if($out['name_key']===''||$out['code_key']==='')self::invalid('code','Informe nome e código válidos.');
        return $out;
    }
    private static function snapshot(object $c,object $r,string $tab): array {
        return match($tab){
            'composicao','fabricantes'=>['items'=>self::links($r->id,$tab==='composicao'?'ingredient':'manufacturer')],
            'prescricao'=>['fields'=>self::decode($r->prescribing),'routes'=>self::links($r->id,'route'),'frequencies'=>self::links($r->id,'frequency')],
            'configuracoes'=>self::decode($r->configuration),'seguranca'=>self::decode($r->safety),'fiscal'=>self::decode($r->fiscal),
            'associados'=>['items'=>self::associations($r->id)],
            'estoque'=>(array)(self::unitParameters($c,$r->id)??[]),
            'situacao'=>['status'=>$r->status,'validated_by'=>$r->validated_by,'validated_at'=>$r->validated_at,'version'=>$r->version],
            default=>array_intersect_key((array)$r,array_flip(['name','trade_name','code','external_code','presentation','category_id','class_id','form_id','measure_id','pack_quantity'])),
        };
    }
    private static function audit(User $u,object $c,int $id,string $action,string $tab,?array $before,array $after): void{
        DB::table('pharmacy_medication_events')->insert(['medication_id'=>$id,'network_id'=>$c->network_id,'unit_id'=>$c->unit_id,'role_id'=>$c->role_id,'actor_id'=>$u->id,'action'=>$action,'section'=>$tab,'before'=>$before===null?null:self::json($before),'after'=>self::json($after),'created_at'=>now()]);
    }
    private static function tx(callable $cb) {
        try{return DB::transaction($cb);}
        catch(QueryException $e){
            if(str_contains($e->getMessage(),'UNIQUE constraint failed')&&str_contains($e->getMessage(),'pharmacy_medications.'))self::invalid('code','Já existe um medicamento com esse código nesta rede.');
            throw $e;
        }
    }
    public static function create(User $u,array $input): int {
        $c=self::scope($u);abort_unless(self::canCreate($u),403);
        return self::tx(function()use($u,$c,$input){
            $data=self::identity($c,$input);
            $id=DB::table('pharmacy_medications')->insertGetId($data+['network_id'=>$c->network_id,'status'=>'draft','version'=>1,'created_by'=>$u->id,'updated_by'=>$u->id,'created_at'=>now(),'updated_at'=>now()]);
            self::audit($u,$c,$id,'created','identificacao',null,self::snapshot($c,self::row($c,$id),'identificacao'));return $id;
        });
    }
    private static function versioned(User $u,object $c,object $r,int $version,array $data): void {
        abort_unless((int)$r->version===$version,409,'Registro alterado. Reabra a página.');
        abort_unless(self::q($c)->where('id',$r->id)->where('version',$version)->update($data+['version'=>$version+1,'updated_by'=>$u->id,'updated_at'=>now()])===1,409);
    }
    private static function links(int $id,string $slot): array {
        return DB::table('pharmacy_medication_references')->where('medication_id',$id)->where('slot',$slot)->orderBy('reference_id')->get(['reference_id','measure_id','amount','registration','barcode'])->map(fn($r)=>(array)$r)->all();
    }
    private static function associations(int $id): array {
        return DB::table('pharmacy_medication_associations')->where('medication_id',$id)->orderBy('related_medication_id')->get(['related_medication_id','kind','quantity'])->map(fn($r)=>(array)$r)->all();
    }
    private static function linkData(object $c,int $id,string $slot,array $items): array {
        $rows=[];$seen=[];
        foreach($items as $item){
            if(!is_array($item))self::invalid('items','Linha inválida.');
            if(empty($item['reference_id'])){
                if(array_filter($item,fn($x)=>$x!==null&&$x!==''))self::invalid('items','Selecione a referência da linha preenchida.');
                continue;
            }
            $rules=['reference_id'=>'required|integer|min:1'];
            if($slot==='ingredient')$rules+=['amount'=>'required|numeric|gt:0|max:999999999|decimal:0,6','measure_id'=>'required|integer|min:1'];
            if($slot==='manufacturer')$rules+=['registration'=>'nullable|string|max:80','barcode'=>'nullable|string|max:30'];
            $v=self::validate($item,$rules);$ref=(int)$v['reference_id'];
            self::ref($c,self::SLOTS[$slot],$ref,'items');
            if(isset($seen[$ref]))self::invalid('items','Referência duplicada.');$seen[$ref]=true;
            if($slot==='ingredient')self::ref($c,'unidades-de-medida',(int)$v['measure_id'],'items');
            $rows[]=$v+['medication_id'=>$id,'slot'=>$slot,'measure_id'=>null,'amount'=>null,'registration'=>null,'barcode'=>null];
        }
        $next=array_map(fn($v)=>array_intersect_key($v,array_flip(['reference_id','measure_id','amount','registration','barcode'])),$rows);
        usort($next,fn($a,$b)=>(int)$a['reference_id']<=>(int)$b['reference_id']);
        return $next;
    }
    private static function writeLinks(int $id,string $slot,array $items):void{
        if(PharmacyMedicationChanges::same(self::links($id,$slot),$items))return;
        DB::table('pharmacy_medication_references')->where('medication_id',$id)->where('slot',$slot)->delete();
        if($items)DB::table('pharmacy_medication_references')->insert(array_map(fn($item)=>$item+['medication_id'=>$id,'slot'=>$slot],$items));
    }
    private static function items(array $input,string $field='items'): array {
        $v=self::validate($input,[$field=>'nullable|array|max:40',$field.'.*'=>'array']);
        return $v[$field]??[];
    }
    private static function configuration(array $input): array {
        $rules=[];foreach(self::FLAGS as $key=>$label)$rules[$key]='required|boolean';
        $rules+=['control_class'=>'nullable|in:'.implode(',',self::CONTROL),'control_reference'=>'nullable|string|max:500','high_alert_reason'=>'nullable|string|max:2000'];
        $v=self::validate($input,$rules);foreach(self::FLAGS as $key=>$label)$v[$key]=(bool)$v[$key];
        if($v['controlled']&&(!($v['control_class']??null)||!($v['control_reference']??null)))self::invalid('control_class','Informe a classificação e a referência técnica vigente.');
        if($v['high_alert']&&!($v['high_alert_reason']??null))self::invalid('high_alert_reason','Informe a justificativa técnica.');
        if(!$v['controlled']){$v['control_class']=null;$v['control_reference']=null;}
        if(!$v['high_alert'])$v['high_alert_reason']=null;
        return $v;
    }
    private static function prescribing(array $input): array {
        $v=self::validate($input,['reference_posology'=>'nullable|string|max:3000','dose_min'=>'nullable|numeric|gt:0|max:999999999|decimal:0,6','dose_max'=>'nullable|numeric|gt:0|max:999999999|decimal:0,6','dose_measure_id'=>'nullable|integer|min:1','interval_min'=>'nullable|integer|min:1|max:100000','interval_max'=>'nullable|integer|min:1|max:100000','instructions'=>'nullable|string|max:3000','technical_reference'=>'nullable|string|max:1000']);
        try {$doses=PrescriptionDoseOptions::normalize($input['dose_options']??null);}
        catch (\InvalidArgumentException $e) {self::invalid('dose_options',$e->getMessage());}
        if($doses){
            if(!isset($v['dose_measure_id']))self::invalid('dose_measure_id','Informe a unidade das doses selecionáveis.');
            $v['dose_options']=$doses;
        }
        if(isset($v['dose_min'],$v['dose_max'])&&$v['dose_min']>$v['dose_max'])self::invalid('dose_max','O limite máximo deve ser igual ou superior ao mínimo.');
        if(isset($v['interval_min'],$v['interval_max'])&&$v['interval_min']>$v['interval_max'])self::invalid('interval_max','O intervalo máximo deve ser igual ou superior ao mínimo.');
        if((isset($v['dose_min'])||isset($v['dose_max']))&&!isset($v['dose_measure_id']))self::invalid('dose_measure_id','Informe a unidade dos limites de dose.');
        if(array_filter($v,fn($x)=>$x!==null&&$x!=='')&&!($v['technical_reference']??null))self::invalid('technical_reference','Informe a fonte técnica dos parâmetros registrados.');
        return $v;
    }
    private static function tabData(object $c,int $id,string $tab,array $input):array{
            switch($tab){
                case 'identificacao':return array_diff_key(self::identity($c,$input),array_flip(['name_key','code_key']));
                case 'configuracoes':return self::configuration($input);
                case 'composicao':return ['items'=>self::linkData($c,$id,'ingredient',self::items($input))];
                case 'fabricantes':return ['items'=>self::linkData($c,$id,'manufacturer',self::items($input))];
                case 'prescricao':
                    $v=self::prescribing($input);
                    if(isset($v['dose_measure_id']))self::ref($c,'unidades-de-medida',(int)$v['dose_measure_id'],'dose_measure_id');
                    $result=['fields'=>$v];
                    foreach(['routes'=>'route','frequencies'=>'frequency'] as $field=>$slot){
                        $ids=self::validate($input,[$field=>'nullable|array|max:40',$field.'.*'=>'integer|min:1|distinct'])[$field]??[];
                        $result[$field]=self::linkData($c,$id,$slot,array_map(fn($x)=>['reference_id'=>$x],$ids));
                    }
                    return $result;
                case 'seguranca':
                    $v=self::validate($input,['review_status'=>'required|in:pending,reviewed','interaction_status'=>'nullable|in:not_assessed,documented,not_identified','contraindication_status'=>'nullable|in:not_assessed,documented,not_identified','alert_level'=>'nullable|in:info,warning,high','interactions'=>'nullable|string|max:5000','contraindications'=>'nullable|string|max:5000','alerts'=>'nullable|string|max:5000','technical_reference'=>'nullable|string|max:1000']);
                    if(($v['review_status']==='reviewed'||!empty($v['interactions'])||!empty($v['contraindications'])||!empty($v['alerts']))&&!($v['technical_reference']??null))self::invalid('technical_reference','Informe a fonte técnica.');
                    if($v['review_status']==='reviewed'&&(!in_array($v['interaction_status']??null,['documented','not_identified'],true)||!in_array($v['contraindication_status']??null,['documented','not_identified'],true)))self::invalid('review_status','Informe a situação da revisão de interações e contraindicações.');
                    if(($v['interaction_status']??null)==='documented'&&!($v['interactions']??null))self::invalid('interactions','Registre a informação técnica identificada.');
                    if(($v['contraindication_status']??null)==='documented'&&!($v['contraindications']??null))self::invalid('contraindications','Registre a informação técnica identificada.');
                    return $v;
                case 'associados':
                    $rows=[];$seen=[];foreach(self::items($input) as $item){
                        if(empty($item['related_medication_id'])){if(!empty($item['quantity']))self::invalid('items','Selecione o medicamento associado.');continue;}
                        $v=self::validate($item,['related_medication_id'=>'required|integer|min:1','kind'=>'required|in:accessory,related','quantity'=>'required|numeric|gt:0|max:999999999|decimal:0,6']);
                        $other=self::row($c,(int)$v['related_medication_id']);
                        if($other->id==$id||$other->status!=='active'||isset($seen[$other->id]))self::invalid('items','Selecione outro medicamento ativo sem duplicidade.');
                        $seen[$other->id]=true;$rows[]=$v+['medication_id'=>$id];
                    }
                    $next=array_map(fn($v)=>array_intersect_key($v,array_flip(['related_medication_id','kind','quantity'])),$rows);
                    usort($next,fn($a,$b)=>(int)$a['related_medication_id']<=>(int)$b['related_medication_id']);
                    return ['items'=>$next];
                case 'fiscal':
                    $v=self::validate($input,['ncm'=>'nullable|regex:/^[0-9]{8}$/','cst'=>'nullable|regex:/^[0-9]{2,3}$/','cfop'=>'nullable|regex:/^[0-9]{4}$/','notes'=>'nullable|string|max:2000']);
                    return $v;
            }
        abort(404);
    }
    private static function writeTab(object $c,int $id,string $tab,array $data):array{
        switch($tab){
            case 'identificacao':return self::identity($c,$data);
            case 'configuracoes':return ['configuration'=>self::json($data)];
            case 'composicao':self::writeLinks($id,'ingredient',$data['items']);return [];
            case 'fabricantes':self::writeLinks($id,'manufacturer',$data['items']);return [];
            case 'prescricao':
                self::writeLinks($id,'route',$data['routes']);
                self::writeLinks($id,'frequency',$data['frequencies']);
                return ['prescribing'=>self::json($data['fields'])];
            case 'seguranca':return ['safety'=>self::json($data)];
            case 'associados':
                DB::table('pharmacy_medication_associations')->where('medication_id',$id)->delete();
                if($data['items'])DB::table('pharmacy_medication_associations')->insert(array_map(fn($item)=>$item+['medication_id'=>$id],$data['items']));
                return [];
            case 'fiscal':return ['fiscal'=>self::json($data)];
        }
        abort(404);
    }
    private static function revisionData(object $r):array{return self::decode($r->revision_data??null);}
    private static function revisionSnapshot(object $c,object $r,string $tab):array{
        $live=self::snapshot($c,$r,$tab);$revision=self::revisionData($r);
        if(!array_key_exists($tab,$revision))return $live;
        return $tab==='identificacao'?array_replace($live,$revision[$tab]):$revision[$tab];
    }
    public static function editorDetails(User $u,object $r):array{
        $c=self::scope($u);$r=self::row($c,$r->id);$data=self::details($u,$r);
        if($r->status==='active'&&($r->revision_status??null)&&PharmacyApprovalQueue::available($u))
            foreach(array_keys($data) as $tab)if($tab!=='estoque')$data[$tab]=self::revisionSnapshot($c,$r,$tab);
        return $data;
    }
    public static function revisionComparison(User $u,int $id):array{
        $c=self::scope($u);$r=self::row($c,$id);$result=[];
        abort_unless(PharmacyApprovalQueue::available($u),403);
        foreach(self::revisionData($r) as $tab=>$data)if(self::canViewTab($u,$tab))
            $result[$tab]=['before'=>self::snapshot($c,$r,$tab),'after'=>self::revisionSnapshot($c,$r,$tab)];
        return $result;
    }
    private static function adminIdentity(array $data):array{return array_intersect_key($data,array_flip(self::ADMIN_IDENTITY));}
    private static function technicalIdentity(array $data):array{return array_diff_key($data,array_flip(self::ADMIN_IDENTITY));}
    private static function physicalChangeGuard(object $c,object $r,array $revision):void{
        $identity=self::snapshot($c,$r,'identificacao');
        $candidate=array_replace($identity,$revision['identificacao']??[]);
        $physical=['name','trade_name','external_code','presentation','pack_quantity','measure_id','form_id'];
        $changed=!PharmacyMedicationChanges::same(array_intersect_key($identity,array_flip($physical)),array_intersect_key($candidate,array_flip($physical)))
            || isset($revision['composicao']);
        if(!$changed)return;
        $linked=Schema::hasTable('pharmacy_warehouse_links')&&DB::table('pharmacy_warehouse_links')->where('medication_id',$r->id)->exists();
        $prescribed=Schema::hasTable('medical_prescription_items')&&Schema::hasColumn('medical_prescription_items','pharmacy_medication_id')&&DB::table('medical_prescription_items')->where('pharmacy_medication_id',$r->id)->exists();
        if($linked||$prescribed)self::invalid('sections.identificacao.presentation','Este medicamento possui vínculo com estoque ou prescrições. Alterações na identidade física ou composição exigem um novo cadastro para preservar a rastreabilidade.');
    }
    private static function statusSnapshot(object $r):array{
        return ['status'=>match($r->revision_status??null){'submitted'=>'submitted','draft','returned'=>'draft',default=>$r->status},'published_status'=>$r->status,'revision_status'=>$r->revision_status??null,'validated_by'=>$r->validated_by,'validated_at'=>$r->validated_at,'version'=>$r->version];
    }
    public static function save(User $u,int $id,int $version,string $tab,array $input): bool {
        $c=self::scope($u);abort_unless(isset(self::TABS[$tab])&&$tab!=='historico'&&$tab!=='estoque',404);
        return self::tx(function()use($u,$c,$id,$version,$tab,$input){
            $r=self::row($c,$id);abort_unless(self::canEdit($u,$r,$tab),403);abort_unless((int)$r->version===$version,409,'Registro alterado. Reabra a página.');
            $before=self::snapshot($c,$r,$tab);$next=self::tabData($c,$id,$tab,$input);
            if($r->status!=='active'){
                if(PharmacyMedicationChanges::same($before,$next))return false;
                if(in_array($tab,['identificacao','composicao'],true))self::physicalChangeGuard($c,$r,[$tab=>$next]);
                self::versioned($u,$c,$r,$version,self::writeTab($c,$id,$tab,$next));
                self::audit($u,$c,$id,'updated',$tab,$before,self::snapshot($c,self::row($c,$id),$tab));
                return true;
            }
            abort_unless($r->validated_by!==null,422,'Cadastro ativo sem validação registrada.');
            $current=self::revisionSnapshot($c,$r,$tab);
            if(PharmacyMedicationChanges::same($current,$next))return false;
            $revision=self::revisionData($r);$data=[];$administrative=false;$technical=false;
            if($tab==='fiscal'){
                $administrative=true;$data=self::writeTab($c,$id,$tab,$next);
            }elseif($tab==='identificacao'){
                $admin=self::adminIdentity($next);
                $administrative=!PharmacyMedicationChanges::same(self::adminIdentity($before),$admin);
                if($administrative)$data=$admin+['code_key'=>self::key($admin['code'])];
                $technical=!PharmacyMedicationChanges::same(self::technicalIdentity($current),self::technicalIdentity($next));
                if($technical){
                    $candidate=self::technicalIdentity($next);
                    if(PharmacyMedicationChanges::same(self::technicalIdentity($before),$candidate))unset($revision[$tab]);
                    else $revision[$tab]=$candidate;
                }
            }else{
                $technical=true;
                if(PharmacyMedicationChanges::same($before,$next))unset($revision[$tab]);
                else $revision[$tab]=$next;
            }
            if($technical){
                self::physicalChangeGuard($c,$r,$revision);
                $data+=['revision_data'=>$revision?self::json($revision):null,
                    'revision_status'=>$revision?(($r->revision_status??null)==='returned'?'returned':'draft'):null];
            }
            self::versioned($u,$c,$r,$version,$data);
            if($administrative)self::audit($u,$c,$id,'administrative_updated',$tab,$tab==='identificacao'?self::adminIdentity($before):$before,
                $tab==='identificacao'?self::adminIdentity($next):$next);
            if($technical)self::audit($u,$c,$id,'revision_updated',$tab,$current,$next);
            return true;
        });
    }
    private static function validateForActivation(object $c,object $r): void{
        foreach(self::ID_REFS as $field=>$kind){
            if(!$r->$field)self::invalid('sections.identificacao.'.$field,'Complete a identificação antes de validar.');
            self::ref($c,$kind,(int)$r->$field,'sections.identificacao.'.$field);
        }
        if(!$r->presentation||!$r->pack_quantity)self::invalid('sections.identificacao.presentation','Informe apresentação e quantidade de conversão.');
        $config=self::section('configuracoes',fn()=>self::configuration(self::decode($r->configuration)));
        foreach(self::SLOTS as $slot=>$kind){
            $items=self::links($r->id,$slot);
            $section=match($slot){'ingredient'=>'composicao','manufacturer'=>'fabricantes',default=>'prescricao'};
            if(($slot==='ingredient'||($slot==='manufacturer'&&$config['manufacturer_required'])||(in_array($slot,['route','frequency'],true)&&$config['prescribable']))&&!$items)
                self::invalid('sections.'.$section.'.items','Complete as referências exigidas nesta aba antes da validação.');
            foreach($items as $item){
                self::ref($c,$kind,(int)$item['reference_id'],'sections.'.$section.'.items');
                if($slot==='ingredient')self::ref($c,'unidades-de-medida',(int)$item['measure_id'],'sections.'.$section.'.items');
            }
        }
        $p=self::decode($r->prescribing);
        if($config['prescribable']&&!($p['technical_reference']??null))self::invalid('sections.prescricao.technical_reference','Informe a fonte técnica de prescrição.');
        if($config['prescribable']&&(self::decode($r->safety)['review_status']??null)!=='reviewed')self::invalid('sections.seguranca.review_status','Conclua a revisão de segurança.');
        if(isset($p['dose_measure_id']))self::ref($c,'unidades-de-medida',(int)$p['dose_measure_id'],'sections.prescricao.dose_measure_id');
        foreach(self::associations($r->id) as $a)if(self::row($c,(int)$a['related_medication_id'])->status!=='active')self::invalid('sections.associados.items','Existe produto associado inativo.');
    }
    public static function transition(User $u,int $id,int $version,string $target,string $reason=''): void {
        self::transitionInternal($u,$id,$version,$target,$reason,false);
    }

    // Entrada separada, inacessível pelo controller normal; somente homologação local.
    public static function simulateDemoRevision(User $u,int $id,int $version): void {
        self::transitionInternal($u,$id,$version,'active',DemoPharmacyValidation::REASON,true);
    }

    private static function transitionInternal(User $u,int $id,int $version,string $target,string $reason,bool $simulation): void {
        $c=self::scope($u);abort_unless(self::canViewTab($u,'identificacao'),403);
        self::tx(function()use($u,$c,$id,$version,$target,$reason,$simulation){
            $r=self::row($c,$id);$manage=self::allowed($u,'medications.manage');$data=[];
            abort_unless((int)$r->version===$version,409);
            if($simulation){
                abort_unless($target==='active'&&self::canValidatePermissions($u),403);
                DemoPharmacyValidation::assertRevision($u,$c,$r,self::revisionData($r));
            }
            if($r->status==='active'&&$target!=='inactive'){
                abort_unless($manage,403);
                abort_unless($r->validated_by!==null,422,'Cadastro ativo sem validação registrada.');
                $revision=self::revisionData($r);$state=$r->revision_status??null;
                $before=self::statusSnapshot($r);
                if($target==='draft'&&$state==='submitted'){
                    if(trim($reason)===''||mb_strlen($reason)>1000)self::invalid('reason','Informe o motivo da devolução.');
                    self::versioned($u,$c,$r,$version,['revision_status'=>'returned']);
                }elseif($target==='submitted'&&in_array($state,['draft','returned'],true)){
                    abort_unless(self::canCreate($u),403);
                    if(!$revision)self::invalid('changes','Nenhuma alteração técnica para validar.');
                    self::versioned($u,$c,$r,$version,['revision_status'=>'submitted']);
                }elseif($target==='active'&&$state==='submitted'){
                    abort_unless($simulation||self::canValidate($u),403);
                    if(!$revision)self::invalid('changes','Nenhuma alteração técnica para validar.');
                    self::physicalChangeGuard($c,$r,$revision);
                    // Valida novamente as referências e os dados, antes de publicar.
                    $updates=[];$prior=[];
                    foreach($revision as $tab=>$data){
                        abort_unless(in_array($tab,['identificacao','configuracoes','composicao','prescricao','seguranca','fabricantes','associados'],true),422);
                        abort_unless(self::canViewTab($u,$tab),403);
                        $prior[$tab]=self::snapshot($c,$r,$tab);
                        $candidate=self::revisionSnapshot($c,$r,$tab);
                        $input=$tab==='prescricao'?($candidate['fields']+['routes'=>array_column($candidate['routes'],'reference_id'),'frequencies'=>array_column($candidate['frequencies'],'reference_id')]):$candidate;
                        $checked=self::section($tab,fn()=>self::tabData($c,$id,$tab,$input));
                        $updates+=self::writeTab($c,$id,$tab,$checked);
                    }
                    self::versioned($u,$c,$r,$version,$updates+['revision_status'=>null,'revision_data'=>null,'validated_by'=>$u->id,'validated_at'=>now()]);
                    $published=self::row($c,$id);
                    self::validateForActivation($c,$published);
                    foreach($prior as $tab=>$snapshot)self::audit($u,$c,$id,'updated',$tab,$snapshot,self::snapshot($c,$published,$tab));
                }else abort(422,'Transição de revisão indisponível.');
                self::audit($u,$c,$id,'status_changed','situacao',$before,self::statusSnapshot(self::row($c,$id))+['reason'=>$reason,'revision'=>true,'homologacao_demo'=>$simulation]);
                return;
            }
            if($r->status==='draft'&&$target==='submitted')abort_unless(self::canCreate($u),403);
            elseif($r->status==='submitted'&&$target==='active'){
                abort_unless(self::canValidate($u),403);
                self::validateForActivation($c,$r);$data=['validated_by'=>$u->id,'validated_at'=>now()];
            }elseif(($r->status==='active'&&in_array($target,['inactive','draft'],true))||(in_array($r->status,['inactive','submitted'],true)&&$target==='draft')){
                abort_unless($manage,403);
                if(trim($reason)===''||mb_strlen($reason)>1000)self::invalid('reason','Informe o motivo (até 1000 caracteres).');
                if($target==='draft')$data=['validated_by'=>null,'validated_at'=>null];
                if($target==='inactive'&&($r->revision_status??null)){
                    self::audit($u,$c,$id,'revision_cancelled','situacao',self::statusSnapshot($r),['status'=>'inactive','reason'=>$reason,'revision'=>true]);
                    $data+=['revision_status'=>null,'revision_data'=>null];
                }
            }else abort(422,'Transição indisponível.');
            self::versioned($u,$c,$r,$version,$data+['status'=>$target]);
            self::audit($u,$c,$id,'status_changed','situacao',self::snapshot($c,$r,'situacao'),self::snapshot($c,self::row($c,$id),'situacao')+['reason'=>$reason]);
        });
    }
    public static function canValidatePermissions(User $u): bool {
        foreach(['identificacao','configuracoes','composicao','prescricao','seguranca','fabricantes','associados'] as $tab)
            if(!self::canViewTab($u,$tab))return false;
        foreach(['view','medications.view','medications.manage','catalog.view','prescribing.configure','safety.configure','controlled.manage'] as $permission)
            if(!self::allowed($u,$permission))return false;
        return true;
    }
    // Validação profissional continua exigindo CRF; a simulação não passa por esta entrada.
    public static function canValidate(User $u): bool {
        if(!self::canValidatePermissions($u))return false;
        return DB::table('professional_registrations')->where('user_id',$u->id)
            ->whereRaw("upper(trim(council)) = ?",['CRF'])->where('active',true)->whereNull('deleted_at')
            ->whereRaw("length(trim(registration_number)) > 0")->whereRaw("length(trim(registration_state)) = 2")
            ->where(fn($q)=>$q->whereNull('issued_at')->orWhereDate('issued_at','<=',today()))
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhereDate('expires_at','>=',today()))->exists();
    }
    public static function contextKey(object $c): string {
        return implode('/',[(int)$c->role_id,(int)$c->network_id,(int)$c->unit_id,(int)($c->location_id??0)]);
    }
    public static function section(string $tab,callable $fn) {
        try{return $fn();}
        catch(ValidationException $e){
            $errors=[];foreach($e->errors() as $field=>$messages)$errors[str_starts_with($field,'sections.')?$field:'sections.'.$tab.'.'.$field]=$messages;
            throw ValidationException::withMessages($errors);
        }
    }
    public static function saveTogether(User $u,?int $id,int $version,int $stockVersion,string $context,string $intent,array $sections,array $changed): int {
        $c=self::scope($u);
        abort_unless(hash_equals(self::contextKey($c),$context),409,'Contexto alterado. Reabra o cadastro.');
        abort_unless(in_array($intent,['save','submit','validate'],true),422);
        return self::tx(function()use($u,$c,$id,$version,$stockVersion,$intent,$sections,$changed){
            $new=$id===null;
            $r=$new?(object)['status'=>'draft']:self::row($c,$id);
            if($new)abort_unless(self::canCreate($u)&&$version===0&&$stockVersion===0,403);
            else abort_unless((int)$r->version===$version,409,'Registro alterado. Reabra a página.');
            // Não aceitar campos de abas que o contexto não pode editar, ainda que sem marcação.
            foreach(array_unique(array_merge(array_keys($sections),array_keys($changed))) as $tab)
                abort_unless(is_string($tab)&&isset(self::TABS[$tab])&&self::canEdit($u,$r,$tab),403);
            foreach($changed as $tab=>$value)abort_unless((string)$value==='1',422);
            if($intent==='save')abort_unless(collect(array_keys(self::TABS))->contains(fn($tab)=>self::canEdit($u,$r,$tab)),403);
            if($intent==='submit')abort_unless(($r->status==='draft'||($r->status==='active'&&self::allowed($u,'medications.manage')))&&self::canCreate($u),403);
            if($intent==='validate')abort_unless(in_array($r->status,['draft','submitted','active'],true)&&self::canValidate($u),403);
            $modified=$new;
            if($new)$id=self::section('identificacao',fn()=>self::create($u,$sections['identificacao']??[]));
            foreach(array_keys(self::TABS) as $tab){
                if(!isset($changed[$tab])||($new&&$tab==='identificacao'))continue;
                $input=$sections[$tab]??[];
                if($tab==='estoque'){
                    $operation=self::allowed($u,'stock.parameters.manage')?'approve':'propose';
                    $modified=self::section($tab,fn()=>self::stock($u,$id,$stockVersion,$operation,$input))||$modified;
                }else{
                    $current=self::row($c,$id);
                    $modified=self::section($tab,fn()=>self::save($u,$id,(int)$current->version,$tab,$input))||$modified;
                }
            }
            if($intent==='save'&&!$modified)self::invalid('changes','Nenhuma alteração foi identificada.');
            $current=self::row($c,$id);
            if($current->status==='active'&&in_array($intent,['submit','validate'],true)&&!($current->revision_status??null))
                self::invalid('changes','Nenhuma alteração técnica para validar. Use Salvar alterações para os dados administrativos.');
            if($intent==='submit'||($intent==='validate'&&($current->status==='draft'||($current->status==='active'&&$current->revision_status!=='submitted')))){
                self::section('identificacao',fn()=>self::transition($u,$id,(int)$current->version,'submitted'));
            }
            if($intent==='validate'){
                $current=self::row($c,$id);
                self::section('identificacao',fn()=>self::transition($u,$id,(int)$current->version,'active'));
            }
            return $id;
        });
    }
    private static function unitParameters(object $c,int $id): ?object {
        return DB::table('pharmacy_medication_unit_parameters')->where('medication_id',$id)->where('network_id',$c->network_id)->where('unit_id',$c->unit_id)->first();
    }
    public static function stock(User $u,int $id,int $version,string $action,array $input): bool{
        $c=self::scope($u);
        abort_unless(in_array($action,['propose','approve','accept'],true),422);
        abort_unless(self::tabWrite($u,'estoque')&&self::allowed($u,$action==='propose'?'stock.parameters.propose':'stock.parameters.manage'),403);
        return self::tx(function()use($u,$c,$id,$version,$action,$input){
            $r=self::row($c,$id);$old=self::unitParameters($c,$id);
            abort_unless((int)($old->version??0)===$version,409);
            if($action==='accept'){
                if(!$old||!$old->proposal)self::invalid('minimum','Não há proposta pendente.');
                $v=self::decode($old->proposal);
            }else{
                $v=self::validate($input,['minimum'=>'required|numeric|min:0|max:999999999|decimal:0,6','maximum'=>'required|numeric|min:0|max:999999999|decimal:0,6','reorder'=>'required|numeric|min:0|max:999999999|decimal:0,6','lead_days'=>'required|integer|min:0|max:3650','conservation'=>'required|in:documented,temperature_controlled,other','temperature_min'=>'nullable|numeric|min:-100|max:100|decimal:0,3','temperature_max'=>'nullable|numeric|min:-100|max:100|decimal:0,3','notes'=>'nullable|string|max:2000']);
                if($v['minimum']>$v['reorder']||$v['reorder']>$v['maximum'])self::invalid('reorder','O ponto de reposição deve estar entre mínimo e máximo.');
                if($v['conservation']==='temperature_controlled'){
                    if(!isset($v['temperature_min'],$v['temperature_max'])||$v['temperature_min']>$v['temperature_max'])self::invalid('temperature_min','Informe um intervalo de temperatura válido.');
                }else{$v['temperature_min']=null;$v['temperature_max']=null;}
                if(!($v['notes']??null))self::invalid('notes','Informe a referência ou orientação de conservação.');
            }
            $data=$action==='propose'?['proposal'=>self::json($v)]:['approved'=>self::json($v),'proposal'=>null];
            $candidate=(object)array_replace((array)($old??(object)[]),$data);
            if($old&&PharmacyMedicationChanges::same(PharmacyMedicationChanges::stockData($old),PharmacyMedicationChanges::stockData($candidate)))return false;
            $data+=['updated_by'=>$u->id,'version'=>$version+1,'updated_at'=>now()];
            if($old)abort_unless(DB::table('pharmacy_medication_unit_parameters')->where('id',$old->id)->where('network_id',$c->network_id)->where('unit_id',$c->unit_id)->where('version',$version)->update($data)===1,409);
            else DB::table('pharmacy_medication_unit_parameters')->insert($data+['medication_id'=>$id,'network_id'=>$c->network_id,'unit_id'=>$c->unit_id,'created_at'=>now()]);
            self::audit($u,$c,$id,'stock_'.$action,'estoque',$old?(array)$old:null,(array)self::unitParameters($c,$id));
            return true;
        });
    }
    public static function details(User $u,object $r): array {
        $c=self::scope($u);$r=self::row($c,(int)$r->id);$data=[];
        foreach(array_keys(self::TABS) as $tab)if($tab!=='historico'&&self::canViewTab($u,$tab))$data[$tab]=self::snapshot($c,$r,$tab);
        return $data;
    }
    public static function options(User $u,?int $id=null): array {
        $c=self::scope($u);
        $query=DB::table('catalog_reference_entries')->where('network_id',$c->network_id);
        if(!self::allowed($u,'catalog.view')){
            $ids=[];if($id){
                $r=self::row($c,$id);
                foreach(self::ID_REFS as $field=>$kind)if($r->$field)$ids[]=$r->$field;
                foreach(self::SLOTS as $slot=>$kind)foreach(self::links($id,$slot) as $item){$ids[]=$item['reference_id'];if($item['measure_id'])$ids[]=$item['measure_id'];}
                $p=self::decode($r->prescribing);if(isset($p['dose_measure_id']))$ids[]=$p['dose_measure_id'];
            }
            $query->whereIn('id',$ids);
        }
        $all=$query->orderBy('name_key')->get(['id','kind','name','code','status'])->groupBy('kind');
        $all['medicamentos']=self::q($c)->where('id','!=',$id??0)->orderBy('name_key')->get(['id','name','code','status']);
        return $all->all();
    }
    public static function history(User $u,int $id){
        $c=self::scope($u);self::row($c,$id);
        abort_unless(self::canViewTab($u,'historico'),403);
        $sections=array_values(array_filter(array_keys(self::TABS),fn($tab)=>$tab!=='estoque'&&self::canViewTab($u,$tab)));
        if(self::canViewTab($u,'identificacao'))$sections[]='situacao';
        return DB::table('pharmacy_medication_events as e')->leftJoin('users as u','u.id','=','e.actor_id')->leftJoin('roles as r','r.id','=','e.role_id')->leftJoin('units as un','un.id','=','e.unit_id')
            ->where('e.network_id',$c->network_id)->where('e.medication_id',$id)->where(function($q)use($u,$c,$sections){$q->whereIn('e.section',$sections);if(self::canViewTab($u,'estoque'))$q->orWhere(fn($s)=>$s->where('e.section','estoque')->where('e.unit_id',$c->unit_id));})
            ->select('e.*','u.name as actor_name','r.name as role_name','un.name as unit_name')->orderByDesc('e.id')->paginate(8);
    }
}
