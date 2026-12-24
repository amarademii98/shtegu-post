@extends('layout')
@php($canCreate = in_array(auth()->user()->role->value, ['client', 'support', 'manager', 'admin']))
@section('actions')
    <button type="button" class="secondary" id="print" disabled>Printo etiketat</button>
    @if ($canCreate)<button type="button" id="new-order">Regjistro porosi</button>@endif
@endsection
@section('content')
    <section class="panel">
        <form class="filters" id="filters">
            <div class="field"><label for="q">Kodi, marrësi ose telefoni</label><input id="q" name="q" type="search"></div>
            <div class="field"><label for="status">Gjendja</label><select id="status" name="status"></select></div>
            <div class="field"><label for="settlement">Barazimi</label>
                <select id="settlement" name="settlement"><option value="">Të gjitha</option><option value="unsettled">Të pabarazuara</option><option value="pending">Në pritje të pagesës</option><option value="settled">Të barazuara (të mbyllura)</option></select></div>
            @unless (auth()->user()->isClient())
                <div class="field"><label for="client_id">Klienti</label><select id="client_id" name="client_id"></select></div>
            @endunless
            <div class="field"><label for="from">Nga data</label><input id="from" name="from" type="date"></div>
            <div class="field"><label for="to">Deri më</label><input id="to" name="to" type="date"></div>
            <button type="submit" class="secondary">Kërko</button>
        </form>
        <div id="orders" aria-live="polite"></div>
    </section>

    @if ($canCreate)
        <dialog id="order-dialog" aria-labelledby="order-title">
            <header><h2 id="order-title">Regjistro porosi</h2></header>
            <div class="panel-body">
                <form class="grid" id="order-form">
                    @unless (auth()->user()->isClient())
                        <div class="field wide"><label for="o-client">Klienti</label><select id="o-client" name="client_id" required></select></div>
                    @endunless
                    <div class="field"><label for="o-name">Emri i marrësit</label><input id="o-name" name="recipient_name" required maxlength="100"></div>
                    <div class="field"><label for="o-phone">Telefoni i marrësit</label><input id="o-phone" name="recipient_phone" type="tel" required placeholder="044 123 456"></div>
                    <div class="field"><label for="o-city">Qyteti</label><input id="o-city" name="recipient_city" list="cities" required maxlength="80"><datalist id="cities"></datalist></div>
                    <div class="field"><label for="o-address">Adresa</label><input id="o-address" name="recipient_address" required maxlength="200"></div>
                    <div class="field"><label for="o-zone">Zona</label><select id="o-zone" name="zone_id" required></select></div>
                    <div class="field"><label for="o-size">Madhësia e pakos</label><select id="o-size" name="package_size_id" required></select></div>
                    <div class="field"><label for="o-desc">Çka ka në pako</label><input id="o-desc" name="description" required maxlength="200"></div>
                    <div class="field"><label for="o-cod">Shuma për arkëtim (€)</label><input id="o-cod" name="cod_amount" type="number" min="0" step="0.01" required></div>
                    <div class="field wide"><label for="o-note">Shënim për korrierin (jo i detyrueshëm)</label><input id="o-note" name="note" maxlength="200"></div>
                    <p class="note wide" id="quote" aria-live="polite">Zgjidh zonën dhe madhësinë për të parë koston.</p>
                    <div class="actions wide"><button type="submit">Regjistro porosinë</button><button type="button" class="secondary" data-close>Mbyll</button></div>
                </form>
            </div>
        </dialog>
    @endif
@endsection
@push('scripts')<script type="module" src="{{ asset('js/porosite.js') }}"></script>@endpush
