@extends('layout')
@section('content')
    <div id="figures"></div>
    @if (in_array(auth()->user()->role->value, ['client', 'manager', 'admin']))
        <div id="overview" hidden>
            <div class="section-head"><h2>Dorëzimet dhe refuzimet</h2>
                <label class="visually-hidden" for="range">Periudha</label>
                <select id="range"><option value="30">30 ditët e fundit</option><option value="7">7 ditët e fundit</option><option value="90">90 ditët e fundit</option><option value="365">12 muajt e fundit</option></select></div>
            <div class="columns">
                <section class="panel"><header><h3>Përqindja e dorëzimit</h3></header><div class="panel-body" id="rate" aria-live="polite"></div></section>
                <section class="panel"><header><h3>Pse refuzohen pakot</h3></header><div class="panel-body" id="reasons"></div></section>
            </div>
            <section class="panel"><header><h3>Shpërndarja e pakove në Kosovë</h3><span id="top-city"></span></header>
                <div class="map-layout"><div class="chart" id="map"></div><div id="cities"></div></div></section>
            <section class="panel" id="clients-panel" hidden><header><h3>Përqindja e dorëzimit sipas klientit</h3></header><div id="clients"></div></section>
        </div>
    @endif
    <div id="panel" aria-live="polite"></div>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/paneli.js') }}"></script>@endpush
