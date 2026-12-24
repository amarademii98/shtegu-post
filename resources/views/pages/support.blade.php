@extends('layout')
@section('actions')@if (auth()->user()->isClient())<button type="button" id="new">Hap kërkesë</button>@endif @endsection
@section('content')
    <section class="panel"><div id="rows"></div></section>
    @if (auth()->user()->isClient())
        <dialog id="new-dialog" aria-labelledby="new-title">
            <header><h2 id="new-title">Hap kërkesë për ndihmë</h2></header>
            <div class="panel-body">
                <form class="grid" id="new-form">
                    <div class="field"><label for="subject">Tema</label><input id="subject" name="subject" required maxlength="150"></div>
                    <div class="field"><label for="order_code">Kodi i porosisë (jo i detyrueshëm)</label><input id="order_code" name="order_code"></div>
                    <div class="field wide"><label for="body">Mesazhi</label><textarea id="body" name="body" rows="4" required maxlength="2000"></textarea></div>
                    <div class="actions wide"><button type="submit">Dërgo</button><button type="button" class="secondary" data-close>Mbyll</button></div>
                </form>
            </div>
        </dialog>
    @endif
    <dialog id="ticket-dialog" aria-labelledby="ticket-title">
        <header><h2 id="ticket-title"></h2></header>
        <div class="panel-body">
            <p id="ticket-order" style="margin-bottom:1rem"></p>
            <div class="messages" id="messages"></div>
            <form class="grid" id="reply-form">
                <div class="field wide"><label for="reply">Përgjigjja</label><textarea id="reply" name="body" rows="3" required maxlength="2000"></textarea></div>
                <div class="actions wide"><button type="submit">Dërgo përgjigjen</button>
                    @unless (auth()->user()->isClient())<button type="button" class="secondary" id="close-ticket">Mbylle kërkesën</button>@endunless</div>
            </form>
            <p style="margin-top:1rem"><button type="button" class="secondary" data-close>Mbyll dritaren</button></p>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/support.js') }}"></script>@endpush
