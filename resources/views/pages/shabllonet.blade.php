@extends('layout')
@section('actions')<button type="button" id="new">Shto shabllon</button>@endsection
@section('content')
    <p class="note" style="margin-bottom:1.5rem">Çmimet e reja vlejnë për porositë e ardhshme. Porositë e regjistruara e ruajnë çmimin e ditës kur janë krijuar.</p>
    <div id="templates"></div>
    <dialog id="dialog" aria-labelledby="dialog-title">
        <header><h2 id="dialog-title"></h2></header>
        <div class="panel-body">
            <form class="grid" id="form">
                <div class="field"><label for="name">Emri i shabllonit</label><input id="name" name="name" required maxlength="80"></div>
                <div class="field"><label for="description">Përshkrimi (jo i detyrueshëm)</label><input id="description" name="description" maxlength="200"></div>
                <div class="wide" id="prices"></div>
                <div class="actions wide"><button type="submit">Ruaj shabllonin</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/shabllonet.js') }}"></script>@endpush
