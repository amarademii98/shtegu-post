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
use App\Models\User;
use App\Models\Zone;
use App\Services\CourierService;
use App\Services\OrderService;
use App\Services\SettlementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Shton shumë të dhëna për testim, pa fshirë asgjë: staf, 18 korrierë, 10 klientë,
 * mbi një mijë porosi dhe kërkesa për ndihmë. Ekzekutohet vetëm një herë.
 */
class MoreDataSeeder extends Seeder
{
    private const DAYS = 75;

    /** Qyteti => pesha (sa shpesh zgjidhet). */
    private const CITIES = [
        'Prishtinë' => 26, 'Prizren' => 15, 'Ferizaj' => 11, 'Pejë' => 9, 'Gjakovë' => 8, 'Gjilan' => 8, 'Mitrovicë' => 7,
        'Podujevë' => 6, 'Vushtrri' => 5, 'Suharekë' => 5, 'Fushë Kosovë' => 5, 'Lipjan' => 4, 'Drenas' => 4, 'Rahovec' => 4,
        'Malishevë' => 3, 'Skenderaj' => 3, 'Istog' => 3, 'Klinë' => 3, 'Deçan' => 3, 'Viti' => 3, 'Kamenicë' => 2,
        'Kaçanik' => 2, 'Shtime' => 2, 'Obiliq' => 2, 'Dragash' => 1,
    ];

    private const STREETS = ['Rr. Nëna Terezë', 'Rr. Skënderbeu', 'Rr. Adem Jashari', 'Rr. e Dëshmorëve', 'Rr. Bill Klinton', 'Rr. Ismail Qemali', 'Lagjja e Re', 'Rr. Ibrahim Rugova', 'Rr. UÇK', 'Rr. Agim Ramadani'];

    private const FIRST = ['Arta', 'Agron', 'Blerina', 'Besnik', 'Drita', 'Dren', 'Edona', 'Ermal', 'Fatos', 'Fjolla', 'Gent', 'Hana', 'Ilir', 'Jehona', 'Kaltrina', 'Kushtrim', 'Leart', 'Lirie', 'Mergim', 'Nita', 'Orges', 'Qendresa', 'Rina', 'Shpend', 'Teuta', 'Uran', 'Valon', 'Vesa', 'Yll', 'Zana'];

    private const LAST = ['Ahmeti', 'Bajrami', 'Berisha', 'Bytyqi', 'Dervishi', 'Elezi', 'Fetahu', 'Gashi', 'Halimi', 'Hoxha', 'Jashari', 'Krasniqi', 'Kelmendi', 'Limani', 'Morina', 'Mustafa', 'Osmani', 'Rama', 'Rexhepi', 'Salihu', 'Shala', 'Thaçi', 'Veliu', 'Zeqiri'];

    /** Biznesi => [qyteti, artikujt, përqindja e dorëzimit]. */
    private const BUSINESSES = [
        'Moda Lule' => ['Prishtinë', ['Fustan', 'Bluzë', 'Pantallona'], 82],
        'Sport Zona' => ['Prizren', ['Atlete', 'Trenerka', 'Top futbolli'], 88],
        'Bukuria Kozmetikë' => ['Ferizaj', ['Set kozmetike', 'Parfum', 'Krem fytyre'], 91],
        'Shtëpia Ime' => ['Gjilan', ['Enë kuzhine', 'Batanije', 'Llambë'], 86],
        'Lodra Land' => ['Pejë', ['Lodër', 'Puzzle', 'Kukull'], 93],
        'Mobile Pro' => ['Prishtinë', ['Telefon', 'Mbështjellës', 'Mbushës'], 84],
        'Orët Alba' => ['Gjakovë', ['Orë dore', 'Byzylyk', 'Unazë'], 79],
        'Bio Fshati' => ['Suharekë', ['Mjaltë', 'Çaj mali', 'Ajvar'], 95],
        'Auto Pjesë Koha' => ['Mitrovicë', ['Filtër vaji', 'Dritë makine', 'Fshirëse'], 90],
        'Bebi Shop' => ['Podujevë', ['Rroba bebesh', 'Biberon', 'Batanije bebesh'], 89],
    ];

    private const TICKETS = [
        ['Pakoja nuk ka arritur ende', 'Klienti im po pret prej tri ditësh. A mund ta kontrolloni ku është?', 'E kontrolluam me korrierin. Dorëzohet nesër paradite.'],
        ['Ndryshim i numrit të telefonit', 'Marrësi e ka ndërruar numrin. Ju lutem korrigjojeni para dërgesës.', 'Numri u korrigjua dhe korrieri u njoftua.'],
        ['Dua ta ul çmimin e porosisë', 'I kam bërë zbritje klientit. A mund ta ndryshoni shumën për arkëtim?', 'Po, çmimi u ndryshua. Shihet te rrugëtimi i pakos.'],
        ['Pako e dëmtuar', 'Klienti thotë se kutia ka ardhur e hapur. Si veprojmë?', 'Na vjen keq. Na dërgoni një foto dhe e shqyrtojmë dëmshpërblimin.'],
        ['Kur bëhet barazimi?', 'Kam mbi 20 porosi të dorëzuara. Kur mund t\'i marr paratë?', 'Hapni kërkesën te Barazimet financiare. Paguhet brenda 24 orësh.'],
        ['Pakoja u shënua e refuzuar gabimisht', 'Klienti thotë se askush nuk e ka thirrur. A mund ta ridërgoni?', 'E ridërguam. Korrieri do ta thërrasë para se të niset.'],
        ['Kërkesë për çmim më të mirë', 'Dërgoj mbi 200 pako në muaj. A mund të kaloj në një shabllon tjetër?', 'Ia përcollëm menaxherit. Do t\'ju njoftojmë sot.'],
        ['Adresë e paplotë', 'Kam harruar ta shkruaj numrin e shtëpisë: është numri 14.', 'E shtuam numrin. Faleminderit për njoftimin.'],
        ['Etiketa nuk printohet', 'Printeri im nxjerr vetëm gjysmën e etiketës.', 'Zgjidhni letrën "Një etiketë për faqe" te faqja e printimit.'],
        ['Dorëzim pas orës 17:00', 'Marrësi punon deri në orën 17. A mund t\'ia sillni më vonë?', 'Po, e shënuam për korrierin.'],
        ['Kthimi i pakove', 'Sa pako të refuzuara më keni në depo?', 'I shihni te Kthimet te klienti. Mund ta hapni kërkesën aty.'],
        ['Fatura e muajit', 'Më duhet një pasqyrë e barazimeve të muajit të kaluar.', null],
    ];

    public function run(OrderService $orders, SettlementService $settlements, CourierService $couriers): void
    {
        if (User::where('email', 'korrier1@shtegu.test')->exists()) {
            $this->command?->warn('Të dhënat shtesë janë shtuar më parë.');

            return;
        }

        $end = now()->copy();
        mt_srand(500);
        try {
            DB::transaction(fn () => $this->seed($orders, $settlements, $couriers, $end));
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
        $this->command?->info('U shtuan 10 klientë, 18 korrierë dhe '.Order::whereIn('client_id', Client::whereIn('business_name', array_keys(self::BUSINESSES))->select('id'))->count().' porosi.');
    }

    private function seed(OrderService $orders, SettlementService $settlements, CourierService $courierService, Carbon $end): void
    {
        Carbon::setTestNow($end->copy()->subDays(self::DAYS + 1));
        $password = Hash::make('password'); // një hash për të gjithë, që mbushja të jetë e shpejtë
        $person = fn (string $email, Role $role) => User::create([
            'name' => $this->name(), 'email' => "{$email}@shtegu.test", 'password' => $password, 'role' => $role,
            'phone' => '044 '.mt_rand(100, 999).' '.mt_rand(100, 999),
        ]);

        $person('menaxher2', Role::Manager);
        $finance = $person('financier2', Role::Financier);
        $refusals = $person('refuzime2', Role::RefusalManager);
        $warehouse = [$person('depo2', Role::Warehouse), $person('depo3', Role::Warehouse), $person('depo4', Role::Warehouse)];
        $support = [$person('support2', Role::Support), $person('support3', Role::Support)];
        $couriers = array_map(fn ($i) => $person("korrier{$i}", Role::Courier), range(1, 18));

        $templates = PriceTemplate::pluck('id')->all();
        $clients = [];
        $number = 4;
        foreach (self::BUSINESSES as $business => [$city]) {
            $clients[] = $person('klient'.$number++, Role::Client)->client()->create([
                'business_name' => $business, 'city' => $city, 'address' => $this->address(),
                'price_template_id' => $templates[array_rand($templates)],
            ]);
        }

        $at = function (Carbon $time, User $user) {
            Carbon::setTestNow($time);
            Auth::setUser($user);
        };

        // Ditët e kaluara: porositë përfundojnë, çdo të shtunë bëhen barazimet
        for ($back = self::DAYS; $back >= 2; $back--) {
            $day = $end->copy()->subDays($back)->startOfDay();
            if (! $day->isSunday()) {
                for ($i = mt_rand(12, 20); $i > 0; $i--) {
                    $client = $clients[array_rand($clients)];
                    $courier = $couriers[array_rand($couriers)];
                    $depot = $warehouse[array_rand($warehouse)];

                    $at($day->copy()->setTime(mt_rand(8, 11), mt_rand(0, 59)), $client->user);
                    $order = $this->order($orders, $client);
                    if (mt_rand(1, 50) === 1) {
                        $orders->moveTo($order, OrderStatus::Cancelled, $client->user, 'Porosia u anulua');

                        continue;
                    }
                    $at($day->copy()->setTime(15, mt_rand(0, 59)), $depot);
                    $order = $orders->moveTo($order, OrderStatus::InWarehouse, $depot, 'U pranua në depo');
                    $at($day->copy()->addDay()->setTime(0, mt_rand(5, 50)), $depot);
                    $order = $orders->moveTo($order, OrderStatus::OutForDelivery, $depot, "U ngarkua te korrieri {$courier->name}", ['courier_id' => $courier->id]);
                    $at($day->copy()->addDay()->setTime(mt_rand(1, 6), mt_rand(0, 59)), $courier);

                    if (mt_rand(1, 100) <= self::BUSINESSES[$client->business_name][2]) {
                        $orders->deliver($order, $courier);

                        continue;
                    }
                    $order = $orders->refuse($order, $courier, array_rand(Refusal::REASONS), null);
                    $at($day->copy()->addDay()->setTime(7, mt_rand(0, 59))->min($end), $refusals);
                    $orders->receiveRefusals($order->refusals()->get(), $refusals);
                    $orders->decideRefusal($order->refusals()->first(), $refusals, 'return');
                }
            }

            if ($day->isSaturday() && $back > 12) {
                Carbon::setTestNow($day->copy()->setTime(17, 0));
                $this->settle($settlements, $courierService, $clients, $couriers, $finance, $refusals);
            }
        }

        $this->today($orders, $settlements, $clients, $couriers, $warehouse, $refusals, $finance, $end, $at);
        $this->tickets($clients, $support, $end, $at);
    }

    /** Pako në çdo gjendje për sot, që çdo rol të ketë punë. */
    private function today(OrderService $orders, SettlementService $settlements, array $clients, array $couriers, array $warehouse, User $refusals, User $finance, Carbon $end, callable $at): void
    {
        $plan = [[OrderStatus::Registered, 24], [OrderStatus::InWarehouse, 28], [OrderStatus::OutForDelivery, 60], [OrderStatus::Delivered, 40], [OrderStatus::Refused, 16]];

        foreach ($plan as [$target, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $client = $clients[$i % count($clients)];
                $courier = $couriers[$i % count($couriers)];
                $depot = $warehouse[$i % count($warehouse)];

                $at($end->copy()->subHours(20)->addMinutes($i), $client->user);
                $order = $this->order($orders, $client);
                if ($target === OrderStatus::Registered) {
                    continue;
                }
                $at($end->copy()->subHours(14)->addMinutes($i), $depot);
                $order = $orders->moveTo($order, OrderStatus::InWarehouse, $depot, 'U pranua në depo');
                if ($target === OrderStatus::InWarehouse) {
                    continue;
                }
                $at($end->copy()->subHours(3)->addMinutes($i), $depot);
                $order = $orders->moveTo($order, OrderStatus::OutForDelivery, $depot, "U ngarkua te korrieri {$courier->name}", ['courier_id' => $courier->id]);
                if ($target === OrderStatus::OutForDelivery) {
                    continue;
                }
                $at($end->copy()->subHour()->addMinutes($i), $courier);
                if ($target === OrderStatus::Delivered) {
                    $orders->deliver($order, $courier);

                    continue;
                }
                $order = $orders->refuse($order, $courier, array_rand(Refusal::REASONS), null);
                if ($i % 2) { // gjysma janë dorëzuar te menaxheri, gjysma ende jo
                    $at($end->copy()->subMinutes(10), $refusals);
                    $orders->receiveRefusals($order->refusals()->get(), $refusals);
                }
            }
        }

        $at($end, $finance);
        foreach (array_slice($couriers, 0, 11) as $courier) {
            if (Order::where('courier_id', $courier->id)->cashWithCourier()->exists()) {
                $settlements->receiveCash($courier, $finance);
            }
        }
        foreach ($clients as $i => $client) {
            Auth::setUser($client->user);
            if ($i < 5 && $settlements->preview($client)['net_amount'] > 0) {
                $settlements->request($client, $client->user, $i % 2 ? 'Me transfer bankar, ju lutem.' : null);
            }
            if ($i >= 6 && $client->orders()->where('status', OrderStatus::ReturnReady)->whereNull('return_request_id')->exists()) {
                $settlements->requestReturn($client, $client->user, null);
            }
        }
    }

    private function settle(SettlementService $settlements, CourierService $courierService, array $clients, array $couriers, User $finance, User $refusals): void
    {
        foreach ($couriers as $courier) {
            Auth::setUser($finance);
            if (Order::where('courier_id', $courier->id)->cashWithCourier()->exists()) {
                $settlements->receiveCash($courier, $finance);
            }
            if (Order::where('courier_id', $courier->id)->courierUnpaid()->exists()) {
                $courierService->pay($courier, $finance);
            }
        }
        foreach ($clients as $client) {
            Auth::setUser($client->user);
            if ($client->orders()->where('status', OrderStatus::ReturnReady)->whereNull('return_request_id')->exists()) {
                $request = $settlements->requestReturn($client, $client->user, null);
                Auth::setUser($refusals);
                $settlements->processReturn($request, $refusals, ['status' => 'completed']);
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

    private function tickets(array $clients, array $support, Carbon $end, callable $at): void
    {
        for ($i = 0; $i < 30; $i++) {
            [$subject, $question, $answer] = self::TICKETS[$i % count(self::TICKETS)];
            $client = $clients[$i % count($clients)];
            $start = $end->copy()->subHours(6 + (30 - $i) * 9);

            $at($start, $client->user);
            $order = $client->orders()->inRandomOrder(7 + $i)->first();
            $ticket = Ticket::create(['client_id' => $client->id, 'order_id' => $order?->id, 'subject' => $subject]);
            $ticket->messages()->create(['user_id' => $client->user_id, 'body' => "Përshëndetje. {$question}"]);

            if ($answer && $i < 22) { // të fundit presin përgjigje
                $agent = $support[$i % count($support)];
                $at($start->copy()->addHours(2), $agent);
                $ticket->messages()->create(['user_id' => $agent->id, 'body' => $answer]);
                $ticket->update(['status' => $i < 11 ? 'closed' : 'answered']);
            }
        }
    }

    private function order(OrderService $orders, Client $client): Order
    {
        static $sizes, $zone;
        $sizes ??= PackageSize::orderBy('max_weight')->pluck('id')->all();
        $zone ??= Zone::where('name', 'Kosovë')->value('id');
        $goods = self::BUSINESSES[$client->business_name][1];

        return $orders->create($client, [
            'recipient_name' => $this->name(), 'recipient_phone' => '049 '.mt_rand(100, 999).' '.mt_rand(100, 999),
            'recipient_city' => $this->city(), 'recipient_address' => $this->address(), 'description' => $goods[array_rand($goods)],
            'package_size_id' => $sizes[min(3, intdiv(mt_rand(0, 47), 14))], 'zone_id' => $zone, 'cod_amount' => mt_rand(20, 240) / 2,
        ], $client->user);
    }

    private function city(): string
    {
        $pick = mt_rand(1, array_sum(self::CITIES));
        foreach (self::CITIES as $city => $weight) {
            if (($pick -= $weight) <= 0) {
                return $city;
            }
        }

        return 'Prishtinë';
    }

    private function name(): string
    {
        return self::FIRST[array_rand(self::FIRST)].' '.self::LAST[array_rand(self::LAST)];
    }

    private function address(): string
    {
        return self::STREETS[array_rand(self::STREETS)].' '.mt_rand(1, 120);
    }
}
