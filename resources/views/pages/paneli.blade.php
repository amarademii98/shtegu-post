@extends('layout')
@section('content')
    <div id="panel" aria-live="polite"></div>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/paneli.js') }}"></script>@endpush
