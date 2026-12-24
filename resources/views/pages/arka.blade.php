@extends('layout')
@section('content')
    <section class="panel"><header><h2>Para që duhet dorëzuar</h2><strong class="num" id="total"></strong></header><div id="couriers"></div></section>
    <section class="panel"><header><h2>Dorëzimet e fundit</h2></header><div id="handovers"></div></section>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/arka.js') }}"></script>@endpush
