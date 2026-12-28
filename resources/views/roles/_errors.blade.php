@if($errors->any())
<div class="vrp-errors" role="alert">
    <strong>Confira os dados informados.</strong>
    @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
</div>
@endif
