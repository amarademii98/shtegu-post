<?php

/*
| Ekranet e aplikacionit: adresa => [titulli, rolet që e shohin].
| Nga kjo listë ndërtohen edhe menyja, edhe rrugët në routes/web.php.
*/
$all = ['admin', 'manager', 'refusal_manager', 'financier', 'warehouse', 'courier', 'support', 'client'];

return [
    'paneli' => ['Paneli', $all],
    'porosite' => ['Porositë', ['admin', 'manager', 'refusal_manager', 'financier', 'warehouse', 'support', 'client']],
    'depo' => ['Depoja', ['warehouse', 'manager', 'admin']],
    'dergesat' => ['Dërgesat e mia', ['courier']],
    'refuzimet' => ['Refuzimet', ['refusal_manager', 'manager', 'admin']],
    'kthimet' => ['Kthimet te klienti', ['client', 'refusal_manager', 'manager', 'admin']],
    'barazimet' => ['Barazimet financiare', ['client', 'financier', 'admin']],
    'arka' => ['Arka e postierëve', ['financier', 'admin']],
    'hyrje-dalje' => ['Hyrje dhe dalje', ['financier', 'manager', 'admin']],
    'raportet' => ['Fitimi', ['financier', 'manager', 'admin']],
    'klientet' => ['Klientët', ['manager', 'admin']],
    'shabllonet' => ['Shabllonet e kostove', ['manager', 'admin']],
    'support' => ['Kërkesat për ndihmë', ['client', 'support', 'manager', 'admin']],
    'stafi' => ['Stafi', ['admin']],
    'historiku' => ['Historiku', ['manager', 'admin']],
    'profili' => ['Fjalëkalimi im', $all],
];
