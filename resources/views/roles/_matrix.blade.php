@php
    $actor=auth()->user();
    $catalog=\App\Services\FunctionalPermissionCatalog::class;
    $access=\App\Services\RolePermissionAccess::class;
    $mode=$mode??'create';
    $canSave=$canSave??true;
    $defaultPermissionIds=$defaultPermissionIds??[];
    $overrides=$overrides??collect();
    $initialModule=$initialModule??array_key_first($groups);
    $columnCount=$mode==='unit'?3:2;
    $submitted=old('revision')!==null || ($mode==='create'&&old('name')!==null);
    $chosen=collect(old('permissions',[]))->filter(fn($id)=>is_scalar($id))->map(fn($id)=>(int)$id)->all();
@endphp
<div class="vrp-flex" data-vrp-matrix data-mode="{{ $mode }}" data-initial-module="{{ $initialModule }}">
    <div class="vrp-filter-grid">
        <label class="vrp-field"><span>Módulo</span>
            <select data-vrp-modules aria-label="Módulo">
                <option value="">Todos os módulos</option>
                @foreach($groups as $key=>$group)
                    <option value="{{ $key }}" data-label="{{ $group['label'] }}">{{ $group['label'] }}</option>
                @endforeach
            </select>
        </label>
        <label class="vrp-field"><span>Funcionalidade</span>
            <select data-vrp-subtabs aria-label="Funcionalidade">
                <option value="">Todas as funcionalidades</option>
            </select>
        </label>
    </div>
    <template data-vrp-section-options>
        @foreach($groups as $key=>$group)
            @foreach($group['sections'] as $sub=>$section)
                <option value="{{ $sub }}" data-parent="{{ $key }}" data-label="{{ $section['label'] }}">{{ $section['label'] }}</option>
            @endforeach
        @endforeach
    </template>
    <div class="vrp-toolbar vrp-search-toolbar">
        <div class="vrp-search">
            <input type="search" data-vrp-search placeholder="Pesquisar qualquer permissão..." aria-label="Pesquisar qualquer permissão" autocomplete="off">
            <button type="button" class="vrp-btn" data-vrp-clear hidden>Limpar</button>
        </div>
        <span class="vrp-muted" data-vrp-count aria-live="polite"></span>
        @if($canSave&&!empty($roleTemplates))
            <button class="vrp-btn" type="button" data-vrp-model-open>Usar função como modelo</button>
        @endif
    </div>
    @if($canSave&&!empty($roleTemplates))
        <dialog class="vrp-model-dialog" data-vrp-model-dialog aria-labelledby="vrp-model-title"
            data-templates="{{ json_encode($roleTemplates,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) }}">
            <div class="vrp-model-head"><h2 id="vrp-model-title">Usar outra função como modelo</h2><button type="button" class="vrp-btn" data-vrp-model-close aria-label="Fechar">Fechar</button></div>
            <div class="vrp-model-body">
                <p>Copie {{ $mode==='unit'?'o resultado das permissões da função nesta unidade':'as permissões padrão de uma função compatível com o escopo' }}.</p>
                <label class="vrp-field"><span>Função de origem</span><select data-vrp-model-source></select></label>
                <div class="vrp-inline-note">Esta é uma cópia independente, não uma vinculação permanente. Nenhum acesso individual, vínculo profissional ou requisito técnico é copiado.</div>
                <p class="vrp-muted" data-vrp-model-info role="status"></p>
            </div>
            <div class="vrp-model-foot">
                <button type="button" class="vrp-btn" data-vrp-model-close>Cancelar</button>
                <button type="button" class="vrp-btn vrp-btn-primary" data-vrp-model-apply disabled>Aplicar ao formulário</button>
            </div>
        </dialog>
    @endif
    <div class="vrp-panel vrp-scroll" data-vrp-scroll>
        <table class="vrp-table vrp-permission-table">
            <thead><tr><th>Permissão</th>
                @if($mode==='unit')<th>Nesta unidade</th><th>Acesso final</th>
                @else<th style="width:160px">Permitir</th>@endif
            </tr></thead>
            <tbody>
                @foreach($groups as $key=>$group)
                    @foreach($group['sections'] as $sub=>$section)
                        @foreach($section['permissions'] as $permission)
                            @php
                                $id=(int)$permission->id;
                                $default=in_array($id,$defaultPermissionIds,true);
                                $override=$overrides->get($id);
                                $state=$override===null?'inherit':($override->allowed?'allow':'deny');
                                $changeable=$canSave&&$access::change($actor,$permission->slug);
                                $shown=$changeable&&$submitted&&$mode==='unit'?old('permissions.'.$id,$state):$state;
                                if(!in_array($shown,['inherit','allow','deny'],true))$shown=$state;
                                $checked=$changeable&&$submitted&&$mode!=='unit'?in_array($id,$chosen,true):$default;
                                $effect=$shown==='inherit'?$default:$shown==='allow';
                                $planned=$catalog::planned($permission);
                                $tabHint=\App\Services\PatientRecordTabs::visibilityHint($permission->slug);
                                $medTab=str_starts_with($permission->slug,'pharmacy.medications.tabs.');
                                $name=preg_replace('/^\[Planejado\]\s*/u','',$permission->name);
                            @endphp
                            <tr data-vrp-permission data-permission-id="{{ $id }}" data-module="{{ $key }}" data-sub="{{ $sub }}" data-search="{{ $name.' '.$permission->slug.' '.$group['label'].' '.$section['label'] }}" data-default="{{ $default?'1':'0' }}">
                                <td>
                                    <div class="vrp-permission" title="{{ $permission->slug }}">{{ $name }}</div>
                                    @if($mode==='unit')
                                        <small class="vrp-default-line">Padrão: <span data-state="{{ $default?'allow':'deny' }}">{{ $default?'Permitido':'Negado' }}</span></small>
                                    @endif
                                    <small data-vrp-path hidden>{{ $group['label'] }} · {{ $section['label'] }}</small>
                                    @if($tabHint)<small>{{ $tabHint }}</small>@endif
                                    @if($planned)<small>Planejado · sem fluxo disponível</small>@endif
                                    @if($medTab)<small>Requer acesso geral e permissões técnicas vigentes</small>@endif
                                    @if(!$changeable&&$canSave)<small>Reservada à administração global</small>@endif
                                </td>
                                @if($mode==='unit')
                                    <td class="vrp-override" data-label="Nesta unidade">
                                        <select aria-label="{{ $name }} nesta unidade" name="permissions[{{ $id }}]" data-state="{{ $shown }}" data-initial="{{ $state }}" @if($changeable) data-vrp-control @else disabled @endif>
                                            <option value="inherit" @selected($shown==='inherit')>Herdar</option>
                                            <option value="allow" @selected($shown==='allow')>Permitir</option>
                                            <option value="deny" @selected($shown==='deny')>Negar</option>
                                        </select>
                                    </td>
                                    <td class="vrp-status" data-label="Acesso final"><span class="vrp-badge" data-vrp-effect data-state="{{ $effect?'allow':'deny' }}">{{ $effect?'Permitido':'Negado' }}</span></td>
                                @else
                                    <td>
                                        <label class="vrp-row" style="gap:7px;cursor:pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $id }}" data-initial="{{ $default?'1':'0' }}" @checked($checked) @if($changeable) data-vrp-control @else disabled @endif aria-label="Permitir {{ $name }}">
                                            <span class="vrp-muted" data-vrp-check-label>{{ $checked?'Permitido':'Negado' }}</span>
                                        </label>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
                <tr data-vrp-empty hidden><td class="vrp-empty" colspan="{{ $columnCount }}">Nenhuma permissão encontrada.</td></tr>
            </tbody>
        </table>
    </div>
</div>
