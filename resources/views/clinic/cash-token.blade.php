@csrf
<input type="hidden" name="action" value="{{ $operation }}">
<input type="hidden" name="unit_id" value="{{ $work->unit_id }}">
<input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="day" value="{{ $today }}">
