@php
    $showRoleSelector=$showRoleSelector??true;
    $contextSection=$contextSection??null;
    $selectedRoleId=(int)($role->id??0);
    $selectedUnitId=(int)($unit->id??0);
    $contextUnits=$units->filter(fn($u)=>(int)$u->network_id===(int)$networkId);
@endphp
<form class="vrp-panel vrp-config-context" data-vrp-context-form method="GET" action="{{ route('roles.index') }}">
    @if($contextSection)<input type="hidden" name="section" value="{{ $contextSection }}">@endif
    <div class="vrp-context-grid">
        <label class="vrp-field"><span>Rede</span>
            <select name="network_id" data-context-network aria-label="Rede">
                <option value="">Selecione uma rede</option>
                @foreach($networks as $network)
                    <option value="{{ $network->id }}" @selected((int)$networkId===(int)$network->id)>{{ $network->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="vrp-field"><span>Unidade</span>
            <select name="unit_id" data-context-unit aria-label="Unidade" @disabled(!$networkId||$contextUnits->isEmpty())>
                <option value="">{{ !$networkId?'Selecione primeiro a rede':($contextUnits->isEmpty()?'Nenhuma unidade disponível':'Selecione uma unidade') }}</option>
                @foreach($contextUnits as $choice)
                    <option value="{{ $choice->id }}" @selected($selectedUnitId===(int)$choice->id)>{{ $choice->name }}{{ $choice->city?' · '.$choice->city:'' }}{{ $choice->state?' / '.$choice->state:'' }}</option>
                @endforeach
            </select>
        </label>
        @if($showRoleSelector)
        <label class="vrp-field vrp-context-role"><span>Função que receberá as permissões</span>
            <select name="role_id" data-context-role aria-label="Função que receberá as permissões" @disabled(!$selectedUnitId||$roleChoices->isEmpty())>
                <option value="">{{ !$selectedUnitId?'Selecione primeiro a unidade':($roleChoices->isEmpty()?'Nenhuma função disponível':'Selecione uma função') }}</option>
                @foreach($roleChoices as $choice)
                    <option value="{{ $choice->id }}" @selected($selectedRoleId===(int)$choice->id)>{{ $choice->name }} · {{ ['global'=>'Global','network'=>'Rede','unit'=>'Unidade'][$choice->scope_type] }}</option>
                @endforeach
            </select>
        </label>
        @endif
    </div>
    <div data-context-submit class="vrp-actions"><button type="submit" class="vrp-btn vrp-btn-primary">Consultar seleção</button></div>
</form>
<script>
(()=> {
    const form=document.querySelector('[data-vrp-context-form]');
    if(!form)return;
    const network=form.querySelector('[data-context-network]');
    const unit=form.querySelector('[data-context-unit]');
    const role=form.querySelector('[data-context-role]');
    const fields=[network,unit,role].filter(Boolean);
    const initial=fields.map(field=>field.value);
    function navigate(level){
        const url=new URL(form.action,window.location.href);
        url.search='';
        const section=form.querySelector('[name=section]')?.value;
        if(section)url.searchParams.set('section',section);
        if(network.value)url.searchParams.set('network_id',network.value);
        if(level!=='network'&&network.value&&unit.value)url.searchParams.set('unit_id',unit.value);
        if(level==='role'&&network.value&&unit.value&&role?.value)url.searchParams.set('role_id',role.value);
        // Keep the actual loaded context visible if the existing unsaved-change warning cancels navigation.
        fields.forEach((field,i)=>field.value=initial[i]);
        const go=()=>window.location.assign(url.toString());
        if(window.VitallisConfirmNavigation)window.VitallisConfirmNavigation(go);
        else go();
    }
    network.addEventListener('change',()=>navigate('network'));
    unit.addEventListener('change',()=>navigate('unit'));
    role?.addEventListener('change',()=>navigate('role'));
    form.querySelector('[data-context-submit]').hidden=true;
    form.addEventListener('submit',e=>{e.preventDefault();navigate('role');});
})();
</script>
