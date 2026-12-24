@extends('layout')
@php($isClient = auth()->user()->isClient())
@section('content')
    <section class="panel">
        <header><h2>{{ $isClient ? 'Kërko barazimin financiar' : 'Hap barazim për një klient' }}</h2></header>
        <div class="panel-body">
            <form class="grid" id="request-form">
                @unless ($isClient)<div class="field"><label for="client_id">Klienti</label><select id="client_id" name="client_id" required></select></div>@endunless
                <div class="wide" id="preview" aria-live="polite">{{ $isClient ? 'Po ngarkohet…' : 'Zgjidh klientin për të parë shumën.' }}</div>
                <div class="field wide"><label for="client_note">Shënim (jo i detyrueshëm)</label><input id="client_note" name="client_note" maxlength="200"></div>
                <div class="wide"><button type="submit">Dërgo kërkesën</button></div>
            </form>
        </div>
    </section>
    <section class="panel"><header><h2>Kërkesat</h2></header><div id="requests"></div></section>
    @include('partials.request-dialog')
@endsection
@push('scripts')<script type="module" src="{{ asset('js/barazimet.js') }}"></script>@endpush
