<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $orders->count() === 1 ? 'Etiketa '.$orders->first()->code : $orders->count().' etiketa' }}</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="print-page">
<header class="no-print print-bar">
    <h1>{{ $orders->count() === 1 ? 'Etiketa '.$orders->first()->code : $orders->count().' etiketa' }}</h1>
    <label for="layout">Letra</label>
    <select id="layout">
        <option value="four">A4, katër etiketa për faqe</option>
        <option value="one">Një etiketë për faqe (printer etiketash)</option>
    </select>
    <button type="button" onclick="window.print()">Printo</button>
</header>
<main class="labels {{ $orders->count() === 1 ? 'one' : 'four' }}" id="labels">
    @foreach ($orders as $order)
        @include('partials.label')
    @endforeach
</main>
<script type="module">
    const select = document.querySelector('#layout');
    const labels = document.querySelector('#labels');
    select.value = labels.classList.contains('one') ? 'one' : 'four';
    select.addEventListener('change', () => { labels.className = `labels ${select.value}`; });
</script>
</body>
</html>
