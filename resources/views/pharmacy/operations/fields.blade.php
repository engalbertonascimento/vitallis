@php $val=fn($field)=>old('_action')===$action?old($field):null; @endphp
@if($action==='link')
    <label>Medicamento validado *<select name="medication_id" required><option value="">Selecione o medicamento</option>@foreach($meds as $m)<option value="{{ $m->id }}" @selected((string)$val('medication_id')===(string)$m->id)>{{ $m->name }} · {{ $m->code }}</option>@endforeach</select></label>
    <label>ID do material existente (opcional)<input name="warehouse_item_id" type="number" min="1" placeholder="ID conferido no almoxarifado" value="{{ $val('warehouse_item_id') }}"><span class="text-xs font-normal text-slate-500">Vazio: cria material exclusivo somente se não houver correspondência exata.</span></label>
@endif
@if(in_array($action,['reconcile','receipt','replenish','purchase'],true))
    <label>Medicamento vinculado *<select name="link_id" required><option value="">Selecione o medicamento</option>@foreach($links as $w)<option value="{{ $w->id }}" @selected((string)$val('link_id')===(string)$w->id)>{{ $w->name }} · {{ $w->unit_label }}</option>@endforeach</select></label>
@endif
@if(in_array($action,['transfer','dispense','dispense_direct','inventory','adjust','issue'],true))
    <label>Lote *<select name="lot_id" required><option value="">Selecione o lote</option>@foreach($lots as $l)<option value="{{ $l->id }}" @selected((string)$val('lot_id')===(string)$l->id)>{{ $l->name }} · {{ $l->batch }} · {{ $ops::decimal($l->milli) }} {{ $l->unit_label }} · {{ $l->expires_on }}</option>@endforeach</select></label>
@endif
@if(in_array($action,['reconcile','receipt','replenish','purchase','transfer','dispense','dispense_direct','return','inventory','adjust','issue'],true))
    <label>{{ in_array($action,['inventory','adjust'],true)?'Quantidade física final':'Quantidade' }} *<input name="quantity" type="number" step="0.001" min="{{ in_array($action,['inventory','adjust'],true)?'0':'0.001' }}" required placeholder="Informe na unidade de estoque" value="{{ $val('quantity') }}"></label>
@endif
@if(in_array($action,['receipt','reconcile'],true))
    <label>Lote *<input name="batch" required maxlength="100" placeholder="Número de lote da embalagem" value="{{ $val('batch') }}"></label>
    <label>Validade *<input type="date" name="expiry" required value="{{ $val('expiry') }}"></label>
@endif
@if($action==='receipt')
    <label>Pedido de compra (opcional)<select name="purchase_id"><option value="">Entrada sem pedido vinculado</option>@foreach($refs->where('kind','purchase') as $ref)<option value="{{ $ref->id }}" @selected((string)$val('purchase_id')===(string)$ref->id)>Pedido #{{ $ref->id }} · {{ $links->firstWhere('id',$ops::data($ref)['link_id'])?->name }}</option>@endforeach</select></label>
@endif
@if($action==='reconcile')
    <p class="text-amber-800 text-xs self-center">Identifica parte do saldo anterior sem aumentar o saldo oficial. Confira fisicamente lote, quantidade e validade.</p>
@endif
@if($action==='purchase')
    <label>Fornecedor *<select name="supplier_id" required><option value="">Selecione o fornecedor</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected((string)$val('supplier_id')===(string)$s->id)>{{ $s->name }}</option>@endforeach</select></label>
    <label>Reposição aprovada (opcional)<select name="replenishment_id"><option value="">Sem reposição vinculada</option>@foreach($refs->where('kind','replenish') as $ref)<option value="{{ $ref->id }}">Reposição #{{ $ref->id }} · {{ $links->firstWhere('id',$ops::data($ref)['link_id'])?->name }}</option>@endforeach</select></label>
@endif
@if($action==='transfer')
    <label>Unidade de destino *<select name="destination_unit_id" required><option value="">Selecione a unidade</option>@foreach($destinations as $d)<option value="{{ $d->id }}" @selected((string)$val('destination_unit_id')===(string)$d->id)>{{ $d->name }}</option>@endforeach</select></label>
@endif
@if(in_array($action,['dispense','dispense_direct'],true))
    <label>Item da prescrição *<select name="rx_id" required><option value="">Selecione item autorizado</option>@foreach($rx->where('remaining','>',0) as $x)<option value="{{ $x->id }}" @selected((string)$val('rx_id')===(string)$x->id)>#{{ $x->prescription_id }} / {{ $x->patient }} · {{ $x->medication_name }} · {{ $ops::decimal($x->remaining) }} {{ $x->authorized_unit }}</option>@endforeach</select></label>
    @if($action==='dispense_direct')<label class="self-center"><input style="width:auto;display:inline" type="checkbox" name="checked" value="1" required> Conferi identificação, prescrição, quantidade e alertas clínicos.</label>@endif
@endif
@if($action==='return')
    <label>Entrega anterior *<select name="dispensation_id" required><option value="">Selecione entrega</option>@foreach($disp as $d)<option value="{{ $d->id }}">Entrega #{{ $d->operation_id }} · lote #{{ $d->lot_id }} · {{ $ops::decimal($d->milli-$d->returned_milli) }} restante para devolução</option>@endforeach</select></label>
    <label class="self-center"><input style="width:auto;display:inline" type="checkbox" name="checked" value="1" required> Identifiquei o material e separei em quarentena. Sem retorno automático ao saldo disponível.</label>
@endif
@if($action==='kit')
    <label>Nome do kit *<input name="name" required maxlength="120" placeholder="Ex.: kit de procedimento" value="{{ $val('name') }}"></label>
    <div class="md:col-span-2 space-y-2"><p class="font-semibold">Componentes (até 8 medicamentos)</p>@for($i=0;$i<8;$i++)<div class="grid grid-cols-2 gap-2"><label>Componente {{ $i+1 }}<select name="components[{{ $i }}][link_id]"><option value="">Selecione medicamento</option>@foreach($links as $w)<option value="{{ $w->id }}">{{ $w->name }} · {{ $w->unit_label }}</option>@endforeach</select></label><label>Quantidade por kit<input type="number" step="0.001" min="0.001" name="components[{{ $i }}][quantity]" placeholder="Quantidade"></label></div>@endfor</div>
@endif