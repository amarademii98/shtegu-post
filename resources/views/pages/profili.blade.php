@extends('layout')
@section('content')
    <section class="panel" style="max-width:34rem"><div class="panel-body">
        <form class="grid" id="form">
            <div class="field wide"><label for="current_password">Fjalëkalimi aktual</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
            <div class="field wide"><label for="password">Fjalëkalimi i ri (së paku 8 shkronja)</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
            <div class="field wide"><label for="password_confirmation">Përsërite fjalëkalimin e ri</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
            <div class="wide"><button type="submit">Ndrysho fjalëkalimin</button></div>
        </form>
    </div></section>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/profili.js') }}"></script>@endpush
