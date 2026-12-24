@extends('layout')
@section('content')
    <section class="panel">
        <header><h2>Prano pako në depo</h2></header>
        <div class="panel-body">
            <form class="track-form" id="receive-form">
                <label class="visually-hidden" for="code">Kodi i etiketës</label>
                <input id="code" name="code" placeholder="Skano ose shkruaj kodin" required autocomplete="off" autofocus>
                <button type="submit">Prano</button>
            </form>
        </div>
    </section>
    <section class="panel">
        <header><h2>Pako në pritje të pranimit</h2></header>
        <div id="waiting"></div>
    </section>
    <section class="panel">
        <header>
            <h2>Pako në depo</h2>
            <form class="actions" id="dispatch-form">
                <label class="visually-hidden" for="courier">Postieri</label>
                <select id="courier" name="courier_id" required style="width:auto"></select>
                <button type="submit">Ngarko të zgjedhurat</button>
            </form>
        </header>
        <div id="stored"></div>
    </section>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/depo.js') }}"></script>@endpush
