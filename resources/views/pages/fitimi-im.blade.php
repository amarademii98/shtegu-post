@extends('layout')
@section('content')
    <dl class="figures" id="today" aria-live="polite"></dl>
    <section class="panel">
        <form class="filters" id="period">
            <div class="field"><label for="from">Nga data</label><input id="from" name="from" type="date" required></div>
            <div class="field"><label for="to">Deri më</label><input id="to" name="to" type="date" required></div>
            <button type="submit" class="secondary">Shfaq</button>
        </form>
        <div id="days" aria-live="polite"></div>
    </section>
    <div class="columns">
        <section class="panel"><header><h2>Sa fitoj për pako</h2></header><div id="fees"></div></section>
        <section class="panel"><header><h2>Pagesat që kam marrë</h2></header><div id="payouts"></div></section>
    </div>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/fitimi-im.js') }}"></script>@endpush
