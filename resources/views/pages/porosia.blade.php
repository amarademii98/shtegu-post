@extends('layout')
@php($role = auth()->user()->role->value)
@section('actions')
    <a class="button secondary" href="/porosite/{{ $order->id }}/etiketa">Printo etiketën</a>
    @if (in_array($role, ['support', 'manager', 'admin']))<button type="button" class="secondary" id="reprice" hidden>Ndrysho çmimin</button>
        <button type="button" class="secondary" id="edit" hidden>Korrigjo marrësin</button>@endif
    @if (in_array($role, ['warehouse', 'refusal_manager', 'manager', 'admin']))<button type="button" class="secondary" id="resize" hidden>Ndrysho madhësinë</button>@endif
    @if (in_array($role, ['client', 'support', 'manager', 'admin']))<button type="button" class="danger" id="cancel" hidden>Anulo porosinë</button>@endif
@endsection
@section('content')
    <div class="columns" id="order" data-id="{{ $order->id }}">
        <div>@include('partials.label')</div>
        <div>
            <section class="panel"><header><h2>Rrugëtimi</h2><span id="status"></span></header><div class="panel-body"><ol class="timeline" id="events"></ol></div></section>
            <section class="panel"><header><h2>Shumat</h2></header><div id="money"></div></section>
            @if (in_array($role, ['manager', 'admin']))
                <section class="panel"><header><h2>Ndryshimet e ruajtura</h2></header><div id="history"></div></section>
            @endif
        </div>
    </div>

    <dialog id="size-dialog" aria-labelledby="size-title">
        <header><h2 id="size-title">Ndrysho madhësinë e pakos</h2></header>
        <div class="panel-body">
            <form class="grid" id="size-form">
                <div class="field wide"><label for="s-size">Madhësia e re</label><select id="s-size" name="package_size_id" required></select></div>
                <div class="field wide"><label for="s-reason">Arsyeja</label><input id="s-reason" name="reason" required maxlength="150" placeholder="p.sh. pesha e matur 7 kg"></div>
                <p class="note wide">Kosto e transportit rillogaritet sipas shabllonit të klientit.</p>
                <div class="actions wide"><button type="submit">Ndrysho madhësinë</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>

    <dialog id="price-dialog" aria-labelledby="price-title">
        <header><h2 id="price-title">Ndrysho çmimin</h2></header>
        <div class="panel-body">
            <form class="grid" id="price-form">
                <div class="field"><label for="p-cod">Arkëtohet nga marrësi (€)</label><input id="p-cod" name="cod_amount" type="number" min="0" step="0.01" required></div>
                <div class="field"><label for="p-delivery">Kosto e transportit (€)</label><input id="p-delivery" name="delivery_cost" type="number" min="0" step="0.01" required></div>
                <div class="field wide"><label for="p-reason">Arsyeja</label><input id="p-reason" name="reason" required maxlength="150" placeholder="p.sh. zbritje e kërkuar nga klienti"></div>
                <p class="note wide">Çmimi i vjetër, arsyeja dhe emri yt ruhen në rrugëtimin e pakos.</p>
                <div class="actions wide"><button type="submit">Ndrysho çmimin</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>

    <dialog id="edit-dialog" aria-labelledby="edit-title">
        <header><h2 id="edit-title">Korrigjo marrësin</h2></header>
        <div class="panel-body">
            <form class="grid" id="edit-form">
                <div class="field"><label for="e-name">Emri i marrësit</label><input id="e-name" name="recipient_name" required maxlength="100"></div>
                <div class="field"><label for="e-phone">Telefoni</label><input id="e-phone" name="recipient_phone" type="tel" required></div>
                <div class="field"><label for="e-city">Qyteti</label><input id="e-city" name="recipient_city" required maxlength="80"></div>
                <div class="field"><label for="e-address">Adresa</label><input id="e-address" name="recipient_address" required maxlength="200"></div>
                <div class="field wide"><label for="e-note">Shënim për korrierin</label><input id="e-note" name="note" maxlength="200"></div>
                <div class="actions wide"><button type="submit">Ruaj</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/porosia.js') }}"></script>@endpush
