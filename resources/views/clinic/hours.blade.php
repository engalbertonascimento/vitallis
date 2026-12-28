@if($errors->has('outside_hours'))
<label class="vt-safety-note" style="display:flex;align-items:center;gap:8px">
<input type="checkbox" name="outside_hours" value="1">
<span>Confirmo a exceção de expediente para o horário informado. Deixe desmarcado se ajustou o horário.</span>
</label>
@endif
