<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Client;
use App\Models\Order;
use App\Models\PackageSize;
use App\Models\PriceTemplate;
use App\Models\Refusal;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Zone;
use App\Services\CourierService;
use App\Services\OrderService;
use App\Services\SettlementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Të dhëna demonstruese. Porositë kalojnë nëpër të njëjtat shërbime si në përdorim real. */
class DatabaseSeeder extends Seeder
{
    private array $users = [];

    /** Të gjitha ose asgjë: nëse instalimi ndërpritet, databaza nuk mbetet e mbushur përgjysmë. */
    public function run(OrderService $orders, SettlementService $settlements): void
    {
        DB::transaction(fn () => $this->seed($orders, $settlements));
        $this->call(MoreDataSeeder::class);
    }

    private function seed(OrderService $orders, SettlementService $settlements): void
    {
        mt_srand(2026); // të njëjtat të dhëna në çdo kompjuter
        $end = now();
        Carbon::setTestNow($end->copy()->startOfMonth()->subMonths(5));

        $this->createUsersAndPrices();
        $clients = Client::all();
        $sizes = PackageSize::pluck('id')->all();
        $zones = Zone::pluck('id')->all();
        $couriers = [$this->users['postier'], $this->users['postier2']];

        $day = now()->copy();
        while ($day->lte($end->copy()->subDays(2))) {
            if (! $day->isSunday()) {
                $count = mt_rand(1, 3);
                for ($i = 0; $i < $count; $i++) {
                    $this->simulateOrder($orders, $clients->random(), $sizes, $zones, $couriers[mt_rand(0, 1)], $day->copy()->setTime(mt_rand(8, 10), mt_rand(0, 59)), $end);
                }
            }

            if ($day->day === 1 || $day->day === 15) {
                $this->addTransactions($day->copy()->setTime(12, 0), $end);
            }

            // Çdo të shtunë barazohen arka, kthimet dhe klientët, përveç dy javëve të fundit
            if ($day->isSaturday() && $day->diffInDays($end) > 12) {
                Carbon::setTestNow($day->copy()->setTime(17, 0));
                $this->settleWeek($settlements, $clients, $couriers);
            }
            $day->addDay();
        }

        Carbon::setTestNow($end);
        $this->createPendingWork($orders, $settlements, $clients, $couriers);
        Carbon::setTestNow();
        Auth::forgetGuards();
    }

    private function createUsersAndPrices(): void
    {
        foreach ([
            'admin' => ['Arben Krasniqi', Role::Admin],
            'menaxher' => ['Vlora Berisha', Role::Manager],
            'refuzime' => ['Driton Gashi', Role::RefusalManager],
            'financier' => ['Teuta Hoxha', Role::Financier],
            'depo' => ['Burim Shala', Role::Warehouse],
            'postier' => ['Liridon Morina', Role::Courier],
            'postier2' => ['Fisnik Bytyqi', Role::Courier],
            'support' => ['Albana Kelmendi', Role::Support],
        ] as $key => [$name, $role]) {
            $this->users[$key] = User::create([
                'name' => $name, 'email' => "{$key}@shtegu.test", 'phone' => '044 '.mt_rand(100, 999).' '.mt_rand(100, 999),
                'password' => 'password', 'role' => $role,
            ]);
        }
        Auth::setUser($this->users['admin']);

        $zones = collect(['Kosovë', 'Shqipëri', 'Maqedoni e Veriut'])->map(fn ($name) => Zone::create(['name' => $name]));
        $sizes = collect([['S', 'E vogël', 2, 0.60], ['M', 'Mesatare', 5, 0.80], ['L', 'E madhe', 15, 1.00], ['XL', 'Shumë e madhe', 30, 1.50]])
            ->map(fn ($s) => PackageSize::create(['code' => $s[0], 'name' => $s[1], 'max_weight' => $s[2], 'courier_fee' => $s[3]]));

        // Çmimi bazë sipas zonës, pastaj shtesa sipas madhësisë dhe zbritja sipas shabllonit
        $base = [2.00, 5.00, 4.50];
        $extra = [0, 0.50, 1.50, 3.00];
        $templates = [];
        foreach (['Standard' => [1.0, 'Për klientët e rinj'], 'Biznes' => [0.9, 'Mbi 100 porosi në muaj'], 'Partner' => [0.8, 'Me kontratë vjetore']] as $name => [$factor, $description]) {
            $template = PriceTemplate::create(['name' => $name, 'description' => $description, 'is_default' => $name === 'Standard']);
            foreach ($sizes as $s => $size) {
                foreach ($zones as $z => $zone) {
                    $template->items()->create([
                        'package_size_id' => $size->id, 'zone_id' => $zone->id,
                        'delivery_price' => round(($base[$z] + $extra[$s]) * $factor, 2),
                        'return_price' => round(($base[$z] + $extra[$s]) * $factor / 2, 2),
                    ]);
                }
            }
            $templates[] = $template;
        }

        foreach ([
            ['klient', 'Erza Rexhepi', 'Butik Era', 'Prishtinë', 'Rr. Nëna Terezë 14', 0],
            ['klient2', 'Kushtrim Zeka', 'TeknoShop', 'Ferizaj', 'Rr. Dëshmorët e Kombit 8', 1],
            ['klient3', 'Blerta Osmani', 'Libraria Ylli', 'Prizren', 'Rr. Adem Jashari 21', 2],
        ] as [$key, $name, $business, $city, $address, $template]) {
            $user = User::create(['name' => $name, 'email' => "{$key}@shtegu.test", 'phone' => '045 '.mt_rand(100, 999).' '.mt_rand(100, 999), 'password' => 'password', 'role' => Role::Client]);
            $user->client()->create(['business_name' => $business, 'city' => $city, 'address' => $address, 'price_template_id' => $templates[$template]->id]);
            $this->users[$key] = $user;
        }
    }

    private function simulateOrder(OrderService $orders, Client $client, array $sizes, array $zones, User $courier, Carbon $start, Carbon $end): void
    {
        $names = ['Agim Hoti', 'Besa Kryeziu', 'Dardan Aliu', 'Elira Maloku', 'Flamur Hasani', 'Genta Bajrami', 'Hana Selimi', 'Ilir Thaçi', 'Jeta Sadiku', 'Korab Rama', 'Leonora Musliu', 'Mentor Dervishi'];
        $places = [['Prishtinë', 'Lagjja Dardania 5'], ['Pejë', 'Rr. Mbretëresha Teutë 30'], ['Gjilan', 'Rr. Idriz Seferi 12'], ['Mitrovicë', 'Rr. Shemsi Ahmeti 7'], ['Gjakovë', 'Rr. UÇK 44'], ['Vushtrri', 'Rr. Skënderbeu 3']];
        $abroad = [2 => [['Tiranë', 'Rr. e Kavajës 101'], ['Durrës', 'Rr. Taulantia 9']], 3 => [['Tetovë', 'Rr. Ilindenska 18'], ['Shkup', 'Çair, Rr. 13']]];
        $goods = ['Butik Era' => ['Fustan', 'Xhaketë', 'Këpucë'], 'TeknoShop' => ['Kufje', 'Mbushës telefoni', 'Orë e mençur'], 'Libraria Ylli' => ['Libra', 'Set për shkollë', 'Çantë']][$client->business_name];

        $zoneIndex = mt_rand(1, 10) > 8 ? mt_rand(1, 2) : 0;
        $place = $zoneIndex ? $abroad[$zoneIndex + 1][mt_rand(0, 1)] : $places[array_rand($places)];

        $at = function (Carbon $time, User $user) {
            Carbon::setTestNow($time);
            Auth::setUser($user);
        };

        if ($start->gt($end)) {
            return;
        }
        $at($start, $client->user);
        $order = $orders->create($client, [
            'recipient_name' => $names[mt_rand(0, 11)], 'recipient_phone' => '049 '.mt_rand(100, 999).' '.mt_rand(100, 999),
            'recipient_city' => $place[0], 'recipient_address' => $place[1], 'description' => $goods[mt_rand(0, 2)],
            'package_size_id' => $sizes[min(3, (int) floor(mt_rand(0, 45) / 12))], 'zone_id' => $zones[$zoneIndex],
            'cod_amount' => mt_rand(24, 180) / 2,
        ], $client->user);

        if (mt_rand(1, 40) === 1) {
            $orders->moveTo($order, OrderStatus::Cancelled, $client->user, 'Porosia u anulua');

            return;
        }

        $step = $start->copy()->addHours(5);
        if ($step->gt($end)) {
            return;
        }
        $at($step, $this->users['depo']);
        $order = $orders->moveTo($order, OrderStatus::InWarehouse, $this->users['depo'], 'U pranua në depo');

        $step = $start->copy()->addDay()->setTime(8, 30);
        if ($step->gt($end)) {
            return;
        }
        $at($step, $this->users['depo']);
        $order = $orders->moveTo($order, OrderStatus::OutForDelivery, $this->users['depo'], "U ngarkua te korrieri {$courier->name}", ['courier_id' => $courier->id]);

        $step = $step->copy()->addHours(mt_rand(2, 7));
        if ($step->gt($end)) {
            return;
        }
        $at($step, $courier);
        if (mt_rand(1, 100) > 14) {
            $orders->deliver($order, $courier);

            return;
        }

        $order = $orders->refuse($order, $courier, array_rand(Refusal::REASONS), null);
        $step = $step->copy()->addDay();
        if ($step->gt($end)) {
            return;
        }
        $at($step, $this->users['refuzime']);
        $orders->receiveRefusals($order->refusals()->get(), $this->users['refuzime']);
        $orders->decideRefusal($order->refusals()->first(), $this->users['refuzime'], 'return');
    }

    private function settleWeek(SettlementService $settlements, $clients, array $couriers): void
    {
        $finance = $this->users['financier'];
        foreach ($couriers as $courier) {
            if (Order::where('courier_id', $courier->id)->cashWithCourier()->exists()) {
                Auth::setUser($finance);
                $settlements->receiveCash($courier, $finance);
            }
            if (Order::where('courier_id', $courier->id)->courierUnpaid()->exists()) {
                Auth::setUser($finance);
                app(CourierService::class)->pay($courier, $finance);
            }
        }
        foreach ($clients as $client) {
            if ($client->orders()->where('status', OrderStatus::ReturnReady)->whereNull('return_request_id')->exists()) {
                Auth::setUser($client->user);
                $request = $settlements->requestReturn($client, $client->user, null);
                Auth::setUser($this->users['refuzime']);
                $settlements->processReturn($request, $this->users['refuzime'], ['status' => 'completed']);
            }
            $preview = $settlements->preview($client);
            if ($preview['delivered_count'] > 0 && $preview['net_amount'] >= 0) {
                Auth::setUser($client->user);
                $settlement = $settlements->request($client, $client->user, null);
                Auth::setUser($finance);
                $settlements->process($settlement, $finance, ['status' => 'paid', 'payment_method' => mt_rand(0, 1) ? 'bank' : 'cash']);
            }
        }
    }

    /** Punë që presin, që secili rol të ketë çfarë të demonstrojë, pavarësisht orës së instalimit. */
    private function createPendingWork(OrderService $orders, SettlementService $settlements, $clients, array $couriers): void
    {
        $now = now()->copy();
        $depot = $this->users['depo'];
        // [klienti, sa pako, deri në cilën gjendje, korrieri]
        $plan = [
            [0, 2, OrderStatus::Registered, 0], [1, 2, OrderStatus::Registered, 0], [2, 1, OrderStatus::Registered, 0],
            [0, 2, OrderStatus::InWarehouse, 0], [2, 2, OrderStatus::InWarehouse, 0],
            [1, 2, OrderStatus::OutForDelivery, 0], [2, 2, OrderStatus::OutForDelivery, 0], [0, 1, OrderStatus::OutForDelivery, 1],
            [0, 3, OrderStatus::Delivered, 0], [1, 4, OrderStatus::Delivered, 0], [2, 2, OrderStatus::Delivered, 1],
            [0, 1, OrderStatus::Refused, 0], [1, 2, OrderStatus::Refused, 1],
            [1, 1, OrderStatus::ReturnReady, 0], [2, 2, OrderStatus::ReturnReady, 1],
        ];
        $people = [['Arta Lushi', 'Prishtinë', 'Lagjja Ulpiana 3'], ['Bekim Ademi', 'Podujevë', 'Rr. Zahir Pajaziti 16'], ['Diellza Kosumi', 'Lipjan', 'Rr. e Dëshmorëve 2'], ['Gëzim Tahiri', 'Suharekë', 'Rr. Brigada 123, 9']];
        $goods = [['Fustan', 'Këpucë'], ['Kufje', 'Orë e mençur'], ['Libra', 'Çantë']];
        $n = 0;

        foreach ($plan as [$c, $count, $target, $courierIndex]) {
            for ($i = 0; $i < $count; $i++, $n++) {
                $client = $clients[$c];
                $courier = $couriers[$courierIndex];
                [$name, $city, $address] = $people[$n % 4];
                $step = function (int $hoursAgo, User $user) use ($now) {
                    Carbon::setTestNow($now->copy()->subHours($hoursAgo));
                    Auth::setUser($user);
                };

                $step(20, $client->user);
                $order = $orders->create($client, [
                    'recipient_name' => $name, 'recipient_phone' => '049 '.mt_rand(100, 999).' '.mt_rand(100, 999),
                    'recipient_city' => $city, 'recipient_address' => $address, 'description' => $goods[$c][$i % 2],
                    'package_size_id' => 1 + $n % 3, 'zone_id' => 1, 'cod_amount' => mt_rand(24, 160) / 2,
                ], $client->user);
                if ($target === OrderStatus::Registered) {
                    continue;
                }
                $step(16, $depot);
                $order = $orders->moveTo($order, OrderStatus::InWarehouse, $depot, 'U pranua në depo');
                if ($target === OrderStatus::InWarehouse) {
                    continue;
                }
                $step(8, $depot);
                $order = $orders->moveTo($order, OrderStatus::OutForDelivery, $depot, "U ngarkua te korrieri {$courier->name}", ['courier_id' => $courier->id]);
                if ($target === OrderStatus::OutForDelivery) {
                    continue;
                }
                $step(4, $courier);
                if ($target === OrderStatus::Delivered) {
                    $orders->deliver($order, $courier);

                    continue;
                }
                $order = $orders->refuse($order, $courier, ['refused', 'wrong_size', 'no_answer'][$n % 3], null);
                if ($target === OrderStatus::Refused && $i === 1) {
                    $step(2, $this->users['refuzime']); // njëra është pranuar në depo, të tjerat janë te korrierët
                    $orders->receiveRefusals($order->refusals()->get(), $this->users['refuzime']);
                }
                if ($target === OrderStatus::ReturnReady) {
                    $step(2, $this->users['refuzime']);
                    $orders->receiveRefusals($order->refusals()->get(), $this->users['refuzime']);
        $orders->decideRefusal($order->refusals()->first(), $this->users['refuzime'], 'return');
                }
            }
        }

        // Korrieri i parë i ka dorëzuar paratë, i dyti ende jo
        Carbon::setTestNow($now->copy()->subHour());
        Auth::setUser($this->users['financier']);
        $settlements->receiveCash($couriers[0], $this->users['financier']);

        // Klienti i dytë kërkon barazimin, klienti i tretë pakot e refuzuara
        Auth::setUser($clients[1]->user);
        $settlements->request($clients[1], $clients[1]->user, 'Ju lutem me transfer bankar.');
        Auth::setUser($clients[2]->user);
        $settlements->requestReturn($clients[2], $clients[2]->user, null);

        $order = $clients[0]->orders()->latest('id')->first();
        Auth::setUser($clients[0]->user);
        $ticket = Ticket::create(['client_id' => $clients[0]->id, 'order_id' => $order->id, 'subject' => 'Ndryshim i adresës së marrësit']);
        $ticket->messages()->create(['user_id' => $clients[0]->user_id, 'body' => 'Përshëndetje, marrësi ka ndërruar adresën. A mund ta korrigjoni para se të niset pakoja?']);
    }

    private function addTransactions(Carbon $date, Carbon $end): void
    {
        if ($date->gt($end)) {
            return;
        }
        Carbon::setTestNow($date);
        Auth::setUser($this->users['financier']);
        $rows = $date->day === 1
            ? [['income', 'Kontratë biznesi', mt_rand(900, 1300), 'Dërgesa mujore me kontratë'], ['expense', 'Qira', 250, 'Qiraja e depos'], ['expense', 'Internet dhe telefon', 35, null]]
            : [['expense', 'Paga', mt_rand(420, 520), 'Paga me orar të shkurtuar'], ['expense', 'Karburant', mt_rand(90, 160), null], ['income', 'Paketim', mt_rand(20, 60), null]];

        foreach ($rows as [$type, $category, $amount, $description]) {
            Transaction::create(['type' => $type, 'category' => $category, 'amount' => $amount, 'date' => $date->toDateString(), 'description' => $description, 'user_id' => $this->users['financier']->id]);
        }
    }
}
