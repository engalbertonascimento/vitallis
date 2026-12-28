<?php

namespace Tests\Unit;

use App\Services\{FunctionalPermissionCatalog as Catalog,PatientRecordTabs as Tabs};
use PHPUnit\Framework\TestCase;

final class PatientRecordTabsTest extends TestCase
{
    public function test_current_tabs_keep_their_permission_requirements():void
    {
        $all=['patients.view','medical_records.view',...array_keys(Tabs::permissions())];
        $sections=Tabs::sections(fn($p)=>in_array($p,$all,true),true);
        $this->assertSame(['summary','nursing','anamnesis','evolutions','prescriptions','exams','conditions','journey','discharge','documents','registration'],array_keys($sections));
        foreach($sections as $section)$this->assertTrue($section[1]);
        $noClinical=Tabs::sections(fn($p)=>in_array($p,['patients.view','patients.registration.view','medical_records.evolutions.view'],true),false);
        $this->assertFalse($noClinical['evolutions'][1]);
        $this->assertTrue($noClinical['registration'][1]);
        $onlySummary=Tabs::sections(fn($p)=>in_array($p,['patients.view','medical_records.view','medical_records.summary.view'],true),false);
        $this->assertTrue($onlySummary['summary'][1]);
        $this->assertFalse($onlySummary['evolutions'][1]);
        $this->assertFalse($onlySummary['conditions'][1]);
        $allergy=Tabs::sections(fn($p)=>in_array($p,['patients.view','medical_records.view','medical_records.allergies.view'],true),true);
        $this->assertTrue($allergy['conditions'][1]);
        $noPatient=Tabs::sections(fn($p)=>$p!=='patients.view',true);
        foreach($noPatient as $section)$this->assertFalse($section[1]);
    }

    public function test_existing_and_new_actions_use_same_tab_groups_without_losing_permissions():void
    {
        foreach(Tabs::TABS as $key=>$tab){
            foreach($tab['view']+($tab['actions']??[]) as $slug=>$name){
                [$module,,$section,$title]=Catalog::location($slug);
                $this->assertSame('medical_records',$module);
                $this->assertSame($key,$section);
                $this->assertSame($tab['catalog_label']??$tab['label'],$title);
            }
        }
        $this->assertSame('evolutions',Catalog::location('medical_records.evolutions.nutrition')[2]);
        $this->assertSame('nutrition',Catalog::location('medical_records.nutrition.view')[2]);
        $this->assertSame('journey',Catalog::location('medical_records.journey.network')[2]);
    }
}
