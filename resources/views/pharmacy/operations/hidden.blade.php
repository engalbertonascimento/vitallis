@csrf
<input type="hidden" name="context_key" value="{{ $contextKey }}">
<input type="hidden" name="request_key" value="{{ (string)\Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="_action" value="{{ $action }}">