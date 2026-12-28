<?php

namespace App\Services;

/** O banco é a fonte da matriz. Slugs novos nunca são descartados por falta de classificação. */
final class FunctionalPermissionCatalog
{
    private const MODULES = [
        'dashboard'=>'Dashboard','patients'=>'Pacientes','appointments'=>'Atendimentos e agenda',
        'schedules'=>'Grades de agenda','medical_records'=>'Prontuário','pharmacy'=>'Farmácia',
        'warehouse'=>'Almoxarifado','assets'=>'Patrimônio','users'=>'Usuários',
        'roles'=>'Funções e permissões','network'=>'Redes e unidades','specialties'=>'Cadastros auxiliares',
        'reports'=>'Relatórios','audit'=>'Auditoria','clinic_cash'=>'Caixa da clínica',
    ];
    private const RECORD = [
        'summary'=>'Resumo clínico','nursing'=>'Acolhimento e sinais vitais','anamnesis'=>'Anamnese',
        'evolutions'=>'Evoluções','diagnoses'=>'Problemas e diagnósticos','allergies'=>'Alergias',
        'encounters'=>'Jornada e atendimentos','journey'=>'Jornada e atendimentos','discharge'=>'Desfecho',
        'attachments'=>'Anexos clínicos','documents'=>'Atestados e documentos','scales'=>'Escalas',
        'procedures'=>'Procedimentos','referrals'=>'Encaminhamentos','incidents'=>'Intercorrências',
        'notifications'=>'Notificações',
    ];
    private const PHARMACY = [
        'medications'=>'Medicamentos — geral','catalog'=>'Cadastros auxiliares','manufacturers'=>'Fabricantes',
        'suppliers'=>'Fornecedores','prescribing'=>'Prescrição e parâmetros','safety'=>'Segurança',
        'controlled'=>'Controle especial','stock'=>'Estoque e parâmetros','entries'=>'Entradas',
        'movements'=>'Movimentações','lots'=>'Lotes e validades','dispensing'=>'Dispensação',
        'kits'=>'Kits','inventory'=>'Inventário','replenishment'=>'Reposição','transfers'=>'Transferências',
        'adjustments'=>'Ajustes','purchases'=>'Compras','reports'=>'Relatórios',
    ];
    public static function human(string $value): string {return ucfirst(str_replace(['_','-'],' ',$value));}
    public static function location(string $slug): array
    {
        $p=explode('.',$slug);$head=$p[0];$part=$p[1]??'geral';$module=$head;$sub='geral';$label='Geral';
        if ($record=PatientRecordTabs::location($slug)) {
            $module='medical_records';[$sub,$label]=$record;
        } elseif ($head==='medical_records') {
            if (count($p)>2) {$sub=$part;$label=self::RECORD[$part]??self::human($part);}
        } elseif ($head==='pharmacy') {
            if ($part==='medications' && ($p[2]??'')==='tabs' && isset($p[3])) {
                $sub='med-'.$p[3];$label='Medicamentos · '.(PharmacyMedication::TABS[$p[3]]??self::human($p[3]));
            } elseif (count($p)>2) {
                $sub=$part;$label=self::PHARMACY[$part]??self::human($part);
            }
        } elseif ($head==='warehouse' && count($p)>2) {
            $sub=$part;$label=['items'=>'Catálogo de materiais','entries'=>'Entradas','exits'=>'Saídas','inventory'=>'Inventário','reports'=>'Relatórios'][$part]??self::human($part);
        } elseif (in_array($head,['permissions','unit_permissions','user_permissions'],true)) {
            $module='roles';$sub=$head;$label=['permissions'=>'Permissões gerais','unit_permissions'=>'Por unidade','user_permissions'=>'Exceções individuais'][$head];
        } elseif (in_array($head,['unit','unit_settings'],true)) {
            $module='network';$sub=$head;$label=$head==='unit'?'Unidades':'Configurações operacionais';
        } elseif ($head==='service_locations') {
            $module='specialties';$sub='locations';$label='Locais de atendimento';
        } elseif (count($p)>2) {
            $sub=$part;$label=self::human($part);
        }
        return [$module,self::MODULES[$module]??self::human($module),$sub,$label];
    }
    public static function group(iterable $permissions): array
    {
        $groups=[];
        foreach ($permissions as $permission) {
            [$module,$title,$sub,$label]=self::location($permission->slug);
            $groups[$module]['label']=$title;
            $groups[$module]['sections'][$sub]['label']=$label;
            $groups[$module]['sections'][$sub]['permissions'][]=$permission;
        }
        uasort($groups,fn($a,$b)=>strnatcasecmp($a['label'],$b['label']));
        foreach ($groups as &$group) {
            uasort($group['sections'],fn($a,$b)=>strnatcasecmp($a['label'],$b['label']));
            foreach($group['sections'] as &$section) usort($section['permissions'],fn($a,$b)=>strnatcasecmp($a->name,$b->name)?:strcmp($a->slug,$b->slug));
            unset($section);
        }
        unset($group);
        return $groups;
    }
    public static function planned(object $permission): bool
    {
        // Apenas opções reservadas que ainda não possuem fluxo; desfecho/diagnósticos foram implementados depois.
        if(in_array($permission->slug,['medical_records.journey.network','medical_records.journey.networks'],true))return true;
        return str_starts_with($permission->name,'[Planejado]')
            && !preg_match('/^medical_records\.(diagnoses|discharge|documents)\./',$permission->slug);
    }
    public static function medicationSlug(string $tab,string $action): string
    {
        return 'pharmacy.medications.tabs.'.$tab.'.'.$action;
    }
}
