@extends('layout')
@section('content')
    <div class="stages" id="stages" role="group" aria-label="Faza e pakos">
        <button type="button" data-stage="courier" aria-pressed="false">Te korrierët <strong>0</strong></button>
        <button type="button" data-stage="depot" aria-pressed="false">Në depo, pa vendim <strong>0</strong></button>
        <button type="button" data-stage="return" aria-pressed="false">Në depo për kthim <strong>0</strong></button>
    </div>
    <section class="panel">
        <div class="panel-body" id="receive-box">
            <form class="track-form" id="receive-form">
                <label class="visually-hidden" for="code">Kodi i pakos</label>
                <input id="code" name="code" placeholder="Skano pakon që e solli korrieri" required autocomplete="off">
                <button type="submit">Prano</button>
            </form>
        </div>
        <div id="refusals" aria-live="polite"></div>
    </section>
    <dialog id="decide-dialog" aria-labelledby="decide-title">
        <header><h2 id="decide-title">Vendos për pakon</h2></header>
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
