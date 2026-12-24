@extends('layout')
@section('actions')<button type="button" class="secondary no-print" onclick="window.print()">Printo raportin</button>@endsection
@section('content')
    <form class="panel filters no-print" id="period">
        <div class="field"><label for="from">Nga data</label><input id="from" name="from" type="date" required></div>
        <div class="field"><label for="to">Deri më</label><input id="to" name="to" type="date" required></div>
        <button type="submit" class="secondary">Llogarit</button>
    </form>
    <dl class="figures" id="summary" aria-live="polite"></dl>
    <section class="panel">
        <header><h2>Hyrjet dhe daljet në 6 muajt e fundit</h2>
            <div class="legend"><span style="--key:var(--brand)">Hyrje</span><span style="--key:var(--orange)">Dalje</span></div></header>
        <div class="panel-body"><div class="chart" id="chart"></div></div>
        <div id="monthly"></div>
    </section>
    <div class="columns">
        <section class="panel"><header><h2>Fitimi sipas klientit</h2></header><div id="clients"></div></section>
        <section class="panel"><header><h2>Hyrje dhe dalje sipas kategorisë</h2></header><div id="categories"></div></section>
    </div>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/raportet.js') }}"></script>@endpush
