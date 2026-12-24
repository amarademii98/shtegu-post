@extends('layout')
@section('actions')<button type="button" id="new">Shto hyrje ose dalje</button>@endsection
@section('content')
    <section class="panel">
        <form class="filters"><div class="field"><label for="filter">Shfaq</label>
            <select id="filter"><option value="">Të gjitha</option><option value="income">Hyrjet</option><option value="expense">Daljet</option></select></div>
            <p class="muted">Kosto e transportit nga porositë llogaritet vetë te Fitimi, nuk shtohet këtu.</p></form>
        <div id="rows"></div>
    </section>
    <dialog id="dialog" aria-labelledby="dialog-title">
        <header><h2 id="dialog-title"></h2></header>
        <div class="panel-body">
            <form class="grid" id="form">
                <div class="field"><label for="type">Lloji</label><select id="type" name="type" required><option value="expense">Dalje</option><option value="income">Hyrje</option></select></div>
                <div class="field"><label for="category">Kategoria</label><select id="category" name="category" required></select></div>
                <div class="field"><label for="amount">Shuma (€)</label><input id="amount" name="amount" type="number" min="0.01" step="0.01" required></div>
                <div class="field"><label for="date">Data</label><input id="date" name="date" type="date" required></div>
                <div class="field wide"><label for="description">Përshkrimi (jo i detyrueshëm)</label><input id="description" name="description" maxlength="200"></div>
                <div class="actions wide"><button type="submit">Ruaj</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/hyrje-dalje.js') }}"></script>@endpush
