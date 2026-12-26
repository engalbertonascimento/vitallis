<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Simulação de QA, nunca substitui CRF em uma validação profissional. */
final class DemoPharmacyValidation
{
    public const MARK = '[DEMO-20261224-FARM01]';
    public const REFERENCE = '[DEMO] Fonte de teste de interface Vitallis. Não é uma referência clínica. NÃO UTILIZAR EM ASSISTÊNCIA REAL.';
    public const RX_FIELDS = ['technical_reference'=>self::REFERENCE,'instructions'=>'[DEMO] Apenas teste do formulário. Não administrar.'];
    public const SAFETY = [
        'review_status'=>'reviewed','interaction_status'=>'documented','contraindication_status'=>'documented','alert_level'=>'high',
        'interactions'=>'[DEMO] Interações não avaliadas clinicamente; produto inexistente.',
        'contraindications'=>'[DEMO] Proibido uso assistencial; produto inexistente.',
        'alerts'=>'[DEMO] NÃO UTILIZAR EM PACIENTES REAIS. Teste de interface, sem dose clínica.',
        'technical_reference'=>self::REFERENCE,
    ];
    public const DOSE_OPTIONS = ['1','2','3'];
    public static function doseFields(): array {
        return self::RX_FIELDS+['dose_measure_id'=>self::reference('unidades-de-medida','VTDEMO-F01-UM-01'),'dose_options'=>self::DOSE_OPTIONS];
    }
    public const REASON = '[HOMOLOGAÇÃO DEMO — SEM CRF] Simulação técnica local. Não equivale a validação profissional ou autorização clínica.';

    public static function isFixtureIdentity(object $row): bool
    {
        if(!preg_match('/^VTDEMO-F01-MED-(17|18|19|20|21|22|23|24|25|26)$/D',(string)($row->code??''),$m))return false;
        return (int)($row->network_id??0)===1
            &&($row->name??null)==='[DEMO] Produto fictício '.$m[1].' — NÃO UTILIZAR'
            &&($row->trade_name??null)==='[DEMO] Simulação QA '.$m[1]
            &&($row->presentation??null)==='Embalagem simulada — sem uso clínico';
    }

    public static function assertLocal(User $actor, object $context): void
    {
        abort_unless(PHP_SAPI==='cli'&&app()->runningInConsole()&&app()->environment('local'),403,'Homologação exclusiva do terminal local.');
        $db=DB::connection();
        abort_unless($db->getDriverName()==='sqlite'&&realpath('database/database.sqlite')!==false
            &&realpath($db->getDatabaseName())===realpath('database/database.sqlite'),403,'Banco de homologação inesperado.');
        abort_unless($actor->active&&$actor->email==='renato.adm@vitallis.com'
            &&(int)$context->user_id===(int)$actor->id&&$context->slug==='pharmacy-pharmacist'
            &&(int)$context->network_id===1&&(int)$context->unit_id===2,403);
        abort_unless(DB::table('networks')->where('id',1)->where('name','Rede Horizonte · DEMO')->where('active',1)->whereNull('deleted_at')->exists()
            &&DB::table('units')->where('id',2)->where('network_id',1)->where('name','Horizonte · Itaigara')->where('active',1)->whereNull('deleted_at')->exists(),403);
    }

    public static function reference(string $kind,string $code): int
    {
        $r=DB::table('catalog_reference_entries')->where('network_id',1)->where('kind',$kind)
            ->where('status','active')->where('code',$code)->first();
        abort_unless($r&&str_starts_with($r->name,'[DEMO]')&&str_contains((string)$r->description,self::MARK),422,'Referência QA indisponível.');
        return (int)$r->id;
    }

    public static function assertFixture(object $r): void
    {
        abort_unless(self::isFixtureIdentity($r)&&$r->status==='active'&&$r->validated_by!==null,403,'Não é produto fictício ativo do lote autorizado.');
        $event=DB::table('pharmacy_medication_events')->where('medication_id',$r->id)->where('network_id',1)
            ->where('unit_id',2)->where('action','created')->where('section','identificacao')->orderBy('id')->first();
        $origin=$event?json_decode($event->after,true):null;
        abort_unless(is_array($origin)&&($origin['name']??null)===$r->name&&($origin['trade_name']??null)===$r->trade_name
            &&($origin['code']??null)===$r->code,403,'Origem DEMO não reconhecida.');
    }

    public static function assertRevision(User $actor,object $context,object $r,array $revision): void
    {
        self::assertLocal($actor,$context);
        self::assertFixture($r);
        abort_unless($r->revision_status==='submitted',422,'A revisão precisa ser submetida primeiro.');
        $keys=array_keys($revision);sort($keys);
        if($keys===['prescricao']){
            $p=$revision['prescricao'];
            abort_unless((PharmacyMedication::decode($r->configuration)['prescribable']??null)===true
                &&PharmacyMedicationChanges::same(PharmacyMedication::decode($r->prescribing),self::RX_FIELDS)
                &&PharmacyMedicationChanges::same(PharmacyMedication::decode($r->safety),self::SAFETY)
                &&PharmacyMedicationChanges::same($p['fields']??[],self::doseFields())
                &&array_column($p['routes']??[],'reference_id')===[self::reference('vias-de-administracao','VTDEMO-F01-VIA-01')]
                &&array_column($p['frequencies']??[],'reference_id')===[self::reference('frequencias','VTDEMO-F01-FREQ-01')],422,'Somente doses fictícias do lote QA são admitidas.');
            return;
        }
        abort_unless($keys===['configuracoes','prescricao','seguranca'],422,'A revisão contém mudanças além das três abas QA.');
        $expected=PharmacyMedication::decode($r->configuration);
        abort_unless(($expected['prescribable']??null)===false,422);
        $expected['prescribable']=true;
        abort_unless(PharmacyMedicationChanges::same($revision['configuracoes'],$expected),422,'Configuração fora da proposta QA.');
        $p=$revision['prescricao'];
        abort_unless(PharmacyMedicationChanges::same($p['fields']??[],self::RX_FIELDS)
            &&array_column($p['routes']??[],'reference_id')===[self::reference('vias-de-administracao','VTDEMO-F01-VIA-01')]
            &&array_column($p['frequencies']??[],'reference_id')===[self::reference('frequencias','VTDEMO-F01-FREQ-01')]
            &&PharmacyMedicationChanges::same($revision['seguranca'],self::SAFETY),422,'Revisão diferente da configuração QA autorizada.');
    }
}
