@extends('layout')
@section('content')
    <dl class="figures" id="summary"></dl>
    <section class="panel alert" id="refusals" hidden>
        <header><h2>Dorëzoja menaxherit të refuzimeve</h2></header>
        <p class="panel-body">Dorëzoji sot. Nesër nuk merr dot pako të reja pa i dorëzuar këto.</p>
        <div id="refusal-rows"></div>
    </section>
    <div class="stops" id="stops" aria-live="polite"></div>
    <dialog id="refuse-dialog" aria-labelledby="refuse-title">
        <header><h2 id="refuse-title">Shëno refuzimin</h2></header>
        <div class="panel-body">
            <form class="grid" id="refuse-form">
                <div class="field wide"><label for="reason">Arsyeja</label><select id="reason" name="reason" required></select></div>
                <div class="field wide"><label for="note">Shënim (jo i detyrueshëm)</label><input id="note" name="note" maxlength="200"></div>
                <div class="actions wide"><button type="submit">Shëno refuzimin</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/dergesat.js') }}"></script>@endpush
