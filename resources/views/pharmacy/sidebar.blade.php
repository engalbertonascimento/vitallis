@php
    $pharmacyActor=auth()->user();
    $pharmacyNav=$pharmacyActor ? \App\Services\PharmacyNavigation::navigation($pharmacyActor) : [];
    $pharmacyOps=$pharmacyActor ? \App\Services\PharmacyOperations::visible($pharmacyActor) : [];
@endphp
@if($pharmacyNav||$pharmacyOps)
    <div class="pt-4 mt-4 border-t border-emerald-700" data-vt-pharmacy-menu>
        <p class="px-4 mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-300">Farmácia</p>
        @if(isset($pharmacyNav['medications']))
            <a href="{{ route('pharmacy.medications.index') }}" @if(request()->routeIs('pharmacy.medications.*')) aria-current="page" @endif class="block rounded-lg px-4 py-3 text-sm {{ request()->routeIs('pharmacy.medications.*')?'bg-emerald-700 font-medium':'text-emerald-100 hover:bg-emerald-700' }}">Medicamentos</a>
        @endif
        @if(isset($pharmacyNav['catalog']))
            <details class="space-y-1" @if(request()->routeIs('pharmacy.catalog.*')) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-4 py-3 text-sm text-emerald-100 hover:bg-emerald-700"><span>Cadastros</span><span aria-hidden="true" class="vt-menu-chevron"></span></summary>
                <div class="space-y-1 pl-4">
                    @foreach($pharmacyNav['catalog'] as $kind=>$label)
                        <a href="{{ route('pharmacy.catalog.index',$kind) }}" @if(request()->routeIs('pharmacy.catalog.*') && request()->route('kind')===$kind) aria-current="page" @endif class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('pharmacy.catalog.*') && request()->route('kind')===$kind?'bg-emerald-700 font-medium':'text-emerald-100 hover:bg-emerald-700' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </details>
        @endif
        @foreach($pharmacyOps as $section=>$item)
            <a href="{{ route('pharmacy.operations.index',$section) }}" class="block rounded-lg px-4 py-3 text-sm {{ request()->routeIs('pharmacy.operations.*') && request()->route('section')===$section?'bg-emerald-700 font-medium':'text-emerald-100 hover:bg-emerald-700' }}">{{ $item[0] }}</a>
        @endforeach
    </div>
@endif