@extends('layout')
@section('content')
    <section class="panel">
        <form class="filters"><div class="field"><label for="entity">Çka ka ndryshuar</label><select id="entity"></select></div></form>
        <div id="rows"></div>
    </section>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/historiku.js') }}"></script>@endpush
