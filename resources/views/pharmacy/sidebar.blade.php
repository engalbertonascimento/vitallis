@php
    $pharmacyActor=auth()->user();
    $pharmacyNav=$pharmacyActor ? \App\Services\PharmacyNavigation::navigation($pharmacyActor) : [];
    $pharmacyOps=$pharmacyActor ? \App\Services\PharmacyOperations::visible($pharmacyActor) : [];
@endphp
@if($pharmacyNav||$pharmacyOps)
    <div class="pt-4 mt-4 border-t border-emerald-700" data-vt-pharmacy-menu>
        <p class="px-4 mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-300">Farmácia</p>
        @if(isset($pharmacyNav['medications']))
            <a href="{{ route('pharmacy.medications.index') }}" @if(request()->routeIs('pharmacy.medications.*')) aria-current="page" @endif class="block rounded-lg px-4 py-3 text-sm {{ request()->routeIs('pharmacy.medications.*')?'bg-emerald-700 font-medium':'text-emerald-50 hover:bg-emerald-700' }}">Medicamentos</a>
        @endif
        @if(isset($pharmacyNav['catalog']))
            @if(!empty($pharmacyNav['catalog']))
                <a data-vt-config-link href="{{ route('pharmacy.catalog.index',array_key_first($pharmacyNav['catalog'])) }}"
                           @if(request()->routeIs('pharmacy.catalog.*')) aria-current="page" @endif
                           class="block rounded-lg px-4 py-3 text-sm {{ request()->routeIs('pharmacy.catalog.*')?'bg-emerald-700 font-medium':'text-emerald-100 hover:bg-emerald-700' }}">Cadastros auxiliares</a>
            @endif
        @endif
        @foreach($pharmacyOps as $section=>$item)
            <a href="{{ route('pharmacy.operations.index',$section) }}" class="block rounded-lg px-4 py-3 text-sm {{ request()->routeIs('pharmacy.operations.*') && request()->route('section')===$section?'bg-emerald-700 font-medium':'text-emerald-50 hover:bg-emerald-700' }}">{{ $item[0] }}</a>
        @endforeach
    </div>
@endif