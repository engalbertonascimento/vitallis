@php
    $fieldTabs = ['subjective_text'=>'Subjetivo','objective_text'=>'Objetivo','assessment_text'=>'Avaliação','plan_text'=>'Plano e conduta','notes'=>'Observações'];
    if ($readOnly) $fieldTabs['addenda']='Adendos';
    $clinicalHints = [
        'nutrition'=>['Relato alimentar e rotina','Medidas e dados observados','Avaliação nutricional','Metas e acompanhamento'],
        'psychology'=>['Demanda relatada','Observações relevantes ao cuidado compartilhado','Avaliação do acompanhamento','Intervenções e próximos passos'],
        'physiotherapy'=>['Limitações relatadas','Mobilidade e função observadas','Avaliação funcional','Intervenções e metas funcionais'],
    ];
    $fieldHints = $readOnly ? [] : ($clinicalHints[$kind ?? ''] ?? []);
@endphp
<nav class="ev-tablist" role="tablist" aria-label="Seções da evolução">
    @foreach($fieldTabs as $key=>$label)
        <button class="ev-tab" id="{{ $prefix }}-tab-{{ $key }}" type="button" role="tab"
            aria-controls="{{ $prefix }}-panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
            tabindex="{{ $loop->first ? '0' : '-1' }}">{{ $label }}</button>
    @endforeach
</nav>
<div class="ev-fields-scroll">
    @if($legacy)
        <p class="ev-legacy">Registro anterior: o texto original foi preservado. As seleções e as observações não foram armazenadas separadamente.</p>
    @endif
    @foreach([
        ['subjective_text',['situation'=>'Situação atual'],'symptoms','Sintomas associados'],
        ['objective_text',['general'=>'Estado geral','consciousness'=>'Nível de consciência','pain'=>'Escala de dor'],null,null],
        ['assessment_text',['assessment_choice'=>'Avaliação'],null,null],
        ['plan_text',[],'conduct','Conduta realizada'],
    ] as [$field,$selects,$checks,$checkLabel])
        <section class="ev-card ev-tabpanel {{ $readOnly ? 'ev-readonly' : '' }}" role="tabpanel" id="{{ $prefix }}-panel-{{ $field }}"
            aria-labelledby="{{ $prefix }}-tab-{{ $field }}" @if($field!=='subjective_text') hidden @endif>
            @if($selects)
                <div class="ev-grid">
                    @foreach($selects as $key=>$label)
                        @php
                            $choices = $key==='pain' ? range(0,10) : $options[$key];
                            $stored = $fieldValues[$key] ?? '';
                            if ($readOnly && $stored!=='' && !in_array((string)$stored,array_map('strval',$choices),true)) $choices[]=$stored;
                        @endphp
                        <div>
                            <label class="ev-label" for="{{ $prefix }}-{{ $key }}">{{ $label }}</label>
                            <select id="{{ $prefix }}-{{ $key }}" name="{{ $key }}" @disabled($readOnly)>
                                <option value="">{{ $legacy ? 'Não registrado separadamente' : 'Não informado' }}</option>
                                @foreach($choices as $option)
                                    <option value="{{ $option }}" @selected(isset($fieldValues[$key]) && (string)$fieldValues[$key]===(string)$option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            @endif
            @if($checks)
                @php
                    $checked = $fieldValues[$checks] ?? [];
                    $checkChoices = $readOnly ? array_unique(array_merge($options[$checks],$checked)) : $options[$checks];
                @endphp
                <fieldset><legend class="ev-label">{{ $checkLabel }}</legend>
                    <div class="ev-checks">
                        @foreach($checkChoices as $choice)
                            <label><input type="checkbox" name="{{ $checks }}[]" value="{{ $choice }}" @checked(in_array($choice,$checked,true)) @disabled($readOnly)><span>{{ $choice }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <label class="ev-label" for="{{ $prefix }}-{{ $field }}">Descrição complementar</label>
            <textarea id="{{ $prefix }}-{{ $field }}" name="{{ $field }}" rows="3" @if($readOnly) readonly @else maxlength="5000" placeholder="{{ $fieldHints[$loop->index] ?? 'Registre as informações clínicas pertinentes.' }}" @endif>{{ $fieldValues[$field] ?? '' }}</textarea>
        </section>
    @endforeach
    <section class="ev-card ev-tabpanel {{ $readOnly ? 'ev-readonly' : '' }}" role="tabpanel" id="{{ $prefix }}-panel-notes" aria-labelledby="{{ $prefix }}-tab-notes" hidden>
        <label class="ev-label" for="{{ $prefix }}-notes">Observações adicionais</label>
        <textarea id="{{ $prefix }}-notes" name="notes" rows="5" @if($readOnly) readonly @else maxlength="5000" placeholder="Registre informações complementares." @endif>{{ $fieldValues['notes'] ?? '' }}</textarea>
    </section>
    @if($readOnly)
        <section class="ev-card ev-tabpanel" role="tabpanel" id="{{ $prefix }}-panel-addenda" aria-labelledby="{{ $prefix }}-tab-addenda" hidden>
            @forelse($recordAddenda as $a)
                <div class="ev-adendo-item ev-readonly">
                    <small>{{ \Illuminate\Support\Carbon::parse($a->created_at)->format('d/m/Y H:i:s') }} · {{ $a->author_name ?? 'Profissional não identificado' }}</small>
                    <p>{{ $a->body }}</p>
                </div>
            @empty
                <p class="ev-status">Nenhum adendo registrado.</p>
            @endforelse
            @if($canAddendum)
                <details class="ev-addendum">
                    <summary>Registrar adendo</summary>
                    <form class="ev-addendum-form" data-url="{{ route('clinical-evolutions.addenda', $record) }}" data-csrf="{{ csrf_token() }}" data-token="{{ (string)\Illuminate\Support\Str::uuid() }}">
                        <label class="ev-label" for="{{ $prefix }}-addendum-body">Complementação ou correção do registro original</label>
                        <textarea id="{{ $prefix }}-addendum-body" name="body" rows="4" maxlength="15000" required></textarea>
                        <div class="ev-final-actions"><button class="ev-btn ev-btn-primary" type="submit">Concluir adendo</button></div>
                        <p class="ev-status" role="status" aria-live="polite"></p>
                    </form>
                </details>
            @endif
        </section>
    @endif
</div>
