@extends('layout')
@section('actions')<button type="button" id="new">Shto person</button>@endsection
@section('content')
    <section class="panel"><div id="rows"></div></section>
    <dialog id="dialog" aria-labelledby="dialog-title">
        <header><h2 id="dialog-title"></h2></header>
        <div class="panel-body">
            <form class="grid" id="form">
                <div class="field"><label for="name">Emri dhe mbiemri</label><input id="name" name="name" required maxlength="100"></div>
                <div class="field"><label for="role">Roli</label><select id="role" name="role" required>
                    <option value="">Zgjidh</option>
                    @foreach (\App\Enums\Role::cases() as $role)
                        @if ($role !== \App\Enums\Role::Client)<option value="{{ $role->value }}">{{ $role->label() }}</option>@endif
                    @endforeach
                </select></div>
                <div class="field"><label for="email">Email për kyçje</label><input id="email" name="email" type="email" required></div>
                <div class="field"><label for="phone">Telefoni</label><input id="phone" name="phone" type="tel" maxlength="30"></div>
                <div class="field wide"><label for="password">Fjalëkalimi</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password"><p class="muted" id="password-hint"></p></div>
                <div class="field wide"><label><input type="checkbox" name="is_active" id="is_active"> Llogaria është aktive</label></div>
                <div class="actions wide"><button type="submit">Ruaj</button><button type="button" class="secondary" data-close>Mbyll</button></div>
            </form>
        </div>
    </dialog>
@endsection
@push('scripts')<script type="module" src="{{ asset('js/stafi.js') }}"></script>@endpush
