<?php

/*
| Ekranet e aplikacionit: adresa => [titulli, rolet që e shohin, ikona].
| Nga kjo listë ndërtohen edhe menyja, edhe rrugët në routes/web.php.
*/
$all = ['admin', 'manager', 'refusal_manager', 'financier', 'warehouse', 'courier', 'support', 'client'];

return [
    'paneli' => ['Ballina', ['admin', 'manager', 'financier', 'warehouse', 'support', 'client'], 'home'],
    'dergesat' => ['Dërgesat e mia', ['courier'], 'truck'],
    'fitimi-im' => ['Shitja dhe fitimi im', ['courier'], 'wallet'],
    'refuzimet' => ['Pakot e refuzuara', ['refusal_manager', 'manager', 'admin'], 'refuse'],
    'kthimet' => ['Kthimet te klienti', ['client', 'refusal_manager', 'manager', 'admin'], 'return'],
    'porosite' => ['Porositë', ['admin', 'manager', 'financier', 'warehouse', 'support', 'client'], 'box'],
    'depo' => ['Depoja', ['warehouse', 'manager', 'admin'], 'warehouse'],
    'barazimet' => ['Barazimet financiare', ['client', 'financier', 'admin'], 'pay'],
    'arka' => ['Arka e korrierëve', ['financier', 'admin'], 'cash'],
    'korrieret' => ['Fitimi i korrierëve', ['financier', 'manager', 'admin'], 'courier'],
    'hyrje-dalje' => ['Hyrje dhe dalje', ['financier', 'manager', 'admin'], 'swap'],
    'raportet' => ['Fitimi i kompanisë', ['financier', 'manager', 'admin'], 'chart'],
    'klientet' => ['Klientët', ['manager', 'admin'], 'client'],
    'shabllonet' => ['Shabllonet e kostove', ['manager', 'admin'], 'price'],
    'support' => ['Kërkesat për ndihmë', ['client', 'support', 'manager', 'admin'], 'help'],
    'stafi' => ['Stafi', ['admin'], 'team'],
    'historiku' => ['Historiku', ['manager', 'admin'], 'history'],
    'profili' => ['Fjalëkalimi im', $all, 'key'],
];
