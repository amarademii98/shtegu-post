@extends('layout')
@section('content')
    <section class="panel">
        <form class="filters" id="filters">
            <div class="field"><label for="decision">Vendimi</label>
                <select id="decision" name="decision"><option value="pending">Në pritje</option><option value="redelivery">Ridërgohet</option><option value="return">Kthehet te klienti</option><option value="">Të gjitha</option></select></div>
        </form>
        <div id="refusals" aria-live="polite"></div>
    </section>
    <dialog id="decide-dialog" aria-labelledby="decide-title">
        <header><h2 id="decide-title">Vendos për refuzimin</h2></header>
        <div class="panel-body">
            <form class="grid" id="decide-form">
                <p class="wide" id="decide-order"></p>
                <div class="field wide"><label for="d-decision">Vendimi</label>
                    <select id="d-decision" name="decision" required><option value="">Zgjidh</option><option value="redelivery">Ridërgo te marrësi</option><option value="return">Kthe te klienti</option></select></div>
                <div class="field wide"><label for="d-note">Shënim (jo i detyrueshëm)</label><input id="d-note" name="decision_note" maxlength="200"></div>
                <div class="actions wide"><button type="submit">Ruaj vendimin</button><a class="button secondary" id="decide-size">Ndrysho madhësinë</a><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/refuzimet.js') }}"></script>@endpush
