@extends('layout')
@section('actions')<button type="button" id="new">Shto klient</button>@endsection
@section('content')
    <section class="panel"><div id="rows"></div></section>
    <dialog id="dialog" aria-labelledby="dialog-title">
        <header><h2 id="dialog-title"></h2></header>
        <div class="panel-body">
            <form class="grid" id="form">
                <div class="field"><label for="business_name">Emri i biznesit</label><input id="business_name" name="business_name" required maxlength="120"></div>
                <div class="field"><label for="price_template_id">Shablloni i kostove</label><select id="price_template_id" name="price_template_id" required></select></div>
                <div class="field"><label for="name">Personi kontaktues</label><input id="name" name="name" required maxlength="100"></div>
                <div class="field"><label for="phone">Telefoni</label><input id="phone" name="phone" type="tel" maxlength="30"></div>
                <div class="field"><label for="city">Qyteti</label><input id="city" name="city" required maxlength="80"></div>
                <div class="field"><label for="address">Adresa</label><input id="address" name="address" required maxlength="200"></div>
                <div class="field"><label for="email">Email për kyçje</label><input id="email" name="email" type="email" required></div>
                <div class="field"><label for="password">Fjalëkalimi</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password"><p class="muted" id="password-hint"></p></div>
                <div class="field wide"><label><input type="checkbox" name="is_active" id="is_active"> Llogaria është aktive</label></div>
                <div class="actions wide"><button type="submit">Ruaj</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/klientet.js') }}"></script>@endpush
