@php
    // vt-recepcao-ficha-v1
    $vtListUser = auth()->user();
    $vtListContext = $vtListUser ? \App\Services\WorkContext::current($vtListUser) : null;
    $canTriage = $vtListContext && $vtListContext->unit_id && $s['record']
        && $vtListUser->hasPermission('medical_records.create')
        && $vtListUser->hasPermission('medical_records.nursing.view')
        && $vtListUser->hasPermission('medical_records.nursing.create')
        && $vtListUser->hasPermission('medical_records.allergies.view');
    $vtListIds = [];
    if ($vtListContext && $vtListContext->network_id && $vtListContext->unit_id
        && $vtListUser->active && $vtListUser->hasPermission('patients.view')
        && $vtListUser->hasPermission('patients.registration.view')
        && !$vtListUser->hasPermission('medical_records.view')) {
        $vtListIds = \Illuminate\Support\Facades\DB::table('patient_network')
            ->where('network_id', $vtListContext->network_id)->where('active',true)
            ->whereIn('patient_id',collect($rows->items())->pluck('patient_id')->unique()->values()->all())
            ->pluck('patient_id')->map(fn($id)=>(int)$id)->all();
    }
    $vtListCanRegistration = fn($a) => $a->patient && $vtListContext
                            && (int)$a->network_id === (int)$vtListContext->network_id
                            && (int)$a->unit_id === (int)$vtListContext->unit_id
                            && in_array((int)$a->patient_id,$vtListIds,true);
    $vtListHasActions = collect($rows->items())->contains(fn($a) => !empty($actions[$a->id]) || ($s['record'] && $a->patient) || $vtListCanRegistration($a));
@endphp
<div id="va-board" data-size="{{ $rows->perPage() }}" data-page="{{ $rows->currentPage() }}" data-total="{{ $rows->total() }}" data-scope="{{ $s['actor']->id }}-{{ $s['global'] ? 'global' : $s['units']->keys()->first() }}-{{ (int)$s['mine'] }}">
    <div class="va-paper">
        <div class="va-wrap">
            <table>
                <thead><tr>
                    <th>Paciente</th><th>Horário</th><th>Chegada</th><th>Espera</th>
                    <th>Profissional / Especialidade</th><th>Unidade / Local</th><th>Situação</th>@if($vtListHasActions)<th>Ações</th>@endif
                </tr></thead>
                <tbody>
                @forelse($rows as $a)
                    @php
                        $name=$a->patient?->social_name ?: ($a->patient?->name ?? 'Paciente indisponível');
                        $un=$s['units']->get($a->unit_id);
                        $read=$s['record'] && $a->patient;
                        $vtListRegistration = $vtListCanRegistration($a);
                        $read = $read || $vtListRegistration;
                        $vtListUrl = $read ? route('patients.show', $vtListRegistration
                            ? ['patient'=>$a->patient,'tab'=>'registration'] : $a->patient) : null;
                        $wait=$a->status==='waiting' && $a->checked_in_at ? max(0,(int) $a->checked_in_at->diffInMinutes(now(),false)) : null;
                    @endphp
                    <tr>
                        <td>
                            @if($read)
                                <a class="va-link" title="{{ $name }}" href="{{ $vtListUrl }}">{{ $name }}</a>
                            @else
                                <strong title="{{ $name }}">{{ $name }}</strong>
                            @endif
                            <small>Nº {{ $a->patient_id }}</small>
                        </td>
                        <td>{{ $a->starts_at->format('H:i') }}</td>
                        <td>{{ $a->checked_in_at?->format('H:i') ?? '—' }}</td>
                        <td>{{ $wait===null?'—':$wait.' min' }}</td>
                        <td><span>{{ $a->professional?->name ?? '—' }}</span><small>{{ $a->schedule?->specialtyRelation?->name ?? $a->schedule?->specialty ?? '—' }}</small></td>
                        <td><span title="{{ $un?->network?->name }} · {{ $un?->name }}">{{ $un?->name }}</span><small>{{ $a->schedule?->serviceLocation?->name ?? $a->schedule?->room ?? '—' }}</small></td>
                        <td>
                            <span class="va-label" data-state="{{ $a->status }}">{{ $labels[$a->status]??$a->status }}</span>
                            @if($pending[$a->id])<small title="A unidade exige uma avaliação de enfermagem vinculada a este agendamento.">Aguardando acolhimento</small>@elseif($a->status==='waiting' && $s['record'] && $nursing->has($a->id))<small>Acolhimento registrado</small>@endif
                        </td>
                        @if($vtListHasActions)
                        <td>
                            @if($actions[$a->id] || $read)
                                <button type="button" class="va-toggle" popovertarget="va-a-{{ $a->id }}" aria-label="Ações de {{ $name }}">Ações ▾</button>
                                <div popover="auto" class="va-menu" id="va-a-{{ $a->id }}">
                                    @if($vtListRegistration)<a href="{{ $vtListUrl }}">Abrir ficha cadastral</a>@elseif($read)<a href="{{ $vtListUrl }}">Abrir prontuário</a>@endif
                                    @if($canTriage && $a->patient?->active && $a->status==='waiting' && !$nursing->has($a->id)
                                        && (int)$a->network_id===(int)$vtListContext->network_id && (int)$a->unit_id===(int)$vtListContext->unit_id)
                                        <a href="{{ route('patients.show',['patient'=>$a->patient,'tab'=>'nursing','nursing_new'=>1,'appointment_id'=>$a->id]) }}">Acolher</a>
                                    @endif
                                    @foreach($actions[$a->id] as $op=>$text)
                                        @php
                                            $explanation = match ($op) {
                                                'confirm' => 'A consulta ficará confirmada. A espera começa somente quando a chegada for registrada.',
                                                'checkin' => 'O paciente passará para Aguardando. O tempo de espera começará a contar agora.',
                                                'start' => 'O paciente passará para Em atendimento e o sistema abrirá o episódio clínico.',
                                                'complete' => 'O atendimento será finalizado e o horário de término será registrado.',
                                                'no_show' => 'O agendamento será marcado como ausente. Verifique se o paciente realmente não compareceu.',
                                                'cancel' => 'O agendamento será cancelado. Confira o paciente e o horário antes de continuar.',
                                                default => 'Deseja continuar?',
                                            };
                                        @endphp
                                        <form method="POST" action="{{ route('attendance.execute',[$a->id,$op]) }}"
                                              data-vit-confirm="{{ $text }}" data-message="{{ $explanation }}"
                                              data-person="{{ $name }} · Nº {{ $a->patient_id }}"
                                              data-detail="{{ $a->starts_at->format('d/m/Y') }} às {{ $a->starts_at->format('H:i') }} · {{ $un?->name }} · {{ $a->professional?->name }}"
                                              data-danger="{{ in_array($op,['cancel','no_show'],true) ? '1' : '0' }}"
                                              data-primary="{{ $op==='confirm' ? 'Confirmar consulta' : $text }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="versao" value="{{ $a->status }}">
                                            <input type="hidden" name="horario" value="{{ $a->getRawOriginal('starts_at') }}">
                                            <input type="hidden" name="unidade" value="{{ $a->unit_id }}">
                                            <input type="hidden" name="paciente" value="{{ $a->patient_id }}">
                                            <button type="submit" @class(['danger'=>in_array($op,['cancel','no_show'])])>{{ $text }}</button>
                                        </form>
                                    @endforeach
                                </div>
                            @else
                                —
                            @endif
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $vtListHasActions ? 8 : 7 }}">Nenhum atendimento para esta data e estes filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <nav aria-label="Paginação">
            <span>{{ $rows->firstItem()??0 }}–{{ $rows->lastItem()??0 }} de {{ $rows->total() }}</span>
            @if(!$rows->onFirstPage())<a href="{{ $rows->previousPageUrl() }}">Anterior</a>@endif
            <span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
            @if($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">Próxima</a>@endif
        </nav>
    </div>
</div>
