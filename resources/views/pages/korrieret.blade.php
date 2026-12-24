@extends('layout')
@php($canEdit = in_array(auth()->user()->role->value, ['manager', 'admin']))
@section('content')
    <section class="panel">
        <header><h2>Sa paguhet korrieri për një pako të dorëzuar</h2></header>
        <div class="panel-body">
            <form id="fees-form">
                <div class="fees" id="fees"></div>
                <p class="note" style="margin:1rem 0">{{ $canEdit ? 'Mund t\'i ndryshosh kurdo. Tarifat e reja vlejnë për pakot që dorëzohen nga ky moment; fitimi i mëparshëm nuk ndryshon.' : 'Tarifat i ndryshon menaxheri ose administratori.' }}</p>
                @if ($canEdit)<button type="submit">Ruaj tarifat</button>@endif
            </form>
        </div>
    </section>
    <section class="panel"><header><h2>Korrierët</h2></header><div id="couriers" aria-live="polite"></div></section>
    <section class="panel"><header><h2>Pagesat e fundit</h2></header><div id="payouts"></div></section>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/korrieret.js') }}"></script>@endpush
