<article class="label">
    <div class="label-top"><span>{{ config('app.name') }}</span><span>{{ $order->packageSize->code }}</span></div>
    <address>
        <span class="muted">Dërguesi</span><br>
        {{ $order->client->business_name }}, {{ $order->client->city }}<br>
        {{ $order->client->address }}, {{ $order->client->user->phone }}
    </address>
    <address>
        <span class="muted">Marrësi</span>
        <div class="to">{{ $order->recipient_name }}</div>
        {{ $order->recipient_address }}<br>
        <strong>{{ $order->recipient_city }}</strong>, {{ $order->zone->name }}<br>
        {{ $order->recipient_phone }}
    </address>
    <div class="split">
        <div><span class="muted">Arkëto</span><strong>{{ number_format($order->cod_amount, 2, ',', '.') }} €</strong></div>
        <div><span class="muted">Madhësia</span><strong>{{ $order->packageSize->code }}</strong></div>
        <div><span class="muted">Data</span><strong>{{ $order->created_at->format('d.m.Y') }}</strong></div>
    </div>
    <div class="barcode">{!! $barcode->svg($order->code) !!}<p>{{ $order->code }}</p></div>
</article>
