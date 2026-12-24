# Udhëzues për mbrojtjen

Lexoje bashkë me kodin e hapur. Profesori mund të kërkojë shpjegim ose ndryshim në cilëndo pjesë.

## 1. Si punon një kërkesë, nga klikimi te databaza

Shembull: klienti regjistron porosi.

1. `public/js/porosite.js`: `onSubmit` lexon formularin dhe thërret `api('POST', 'orders', data)`.
2. `public/js/app.js`: funksioni `api` dërgon JSON me `fetch` te `/api/orders`, me token-in CSRF.
3. `routes/api.php`: rruga kontrollon `auth`, `active` dhe `role:client,support,manager,admin`.
4. `OrderController@store`: validon të dhënat.
5. `OrderService@create`: merr çmimin nga shablloni dhe ruan porosinë brenda një transaksioni.
6. `RecordsHistory`: shkruan vetë ndryshimin në tabelën `audits`.
7. Përgjigjja kthehet si JSON me kodin 201 dhe tabela rifreskohet pa u ringarkuar faqja.

## 2. Pyetje që mund të bëhen

**Si llogaritet fitimi?** Shuma që paguan marrësi i takon klientit. Fitimi = kosto e transportit + kosto e kthimeve + hyrjet e tjera − fitimi i korrierëve − daljet (`ReportService@profit`).

**Si llogaritet barazimi?** Para të arkëtuara − transporti − kthimet (`SettlementService@calculate`). Porosia hyn vetëm kur korrieri i ka dorëzuar paratë në arkë.

**Pse çmimi ruhet te porosia dhe jo vetëm te shablloni?** Që ndryshimi i shabllonit të mos i ndryshojë porositë e vjetra.

**Sa fiton korrieri?** Një tarifë për çdo pako të dorëzuar, sipas madhësisë: S 0,60 €, M 0,80 €, L 1,00 €, XL 1,50 €. Menaxheri i ndryshon te "Fitimi i korrierëve". Tarifa kopjohet te porosia në momentin e dorëzimit, prandaj ndryshimi nuk e prek fitimin e mëparshëm (`OrderService@deliver`).

**Si detyrohet korrieri t'i dorëzojë refuzimet?** Pakoja mbetet në ngarkimin e tij derisa menaxheri i refuzimeve ta pranojë (`refusals.received_at`). Nëse ka refuzime nga ditët e kaluara, depoja nuk mund t'i ngarkojë pako të reja (`WarehouseController@dispatchToCourier`).

**Si llogaritet përqindja e dorëzimit?** Të dorëzuara / (të dorëzuara + të refuzuara). Pakot që janë ende rrugës nuk hyjnë (`OverviewService@percent`).

**Si punon harta?** Serveri numëron pakot sipas qytetit dhe i lidh me koordinatat te `config/cities.php`. JavaScript-i (`ballina.js`) e vizaton kufirin dhe rrathët si SVG; sipërfaqja e rrethit rritet me numrin e pakove.

**Kush e ndryshon çmimin?** Vetëm support, menaxheri dhe administratori, me arsye të detyrueshme dhe vetëm para barazimit (`OrderService@changePrice`).

**Si pengohet barazimi i dyfishtë?** `settlement_id` duhet të jetë bosh dhe rreshtat bllokohen me `lockForUpdate` brenda transaksionit.

**Pse klienti nuk sheh porosinë e tjetrit?** `Order::scopeVisibleTo` e filtron query-n në server; përgjigjja është 404.

**Ku ruhet fjalëkalimi?** Si hash bcrypt, përmes `'password' => 'hashed'` te modeli `User`.

**Si mbrohemi nga XSS, SQL injection dhe CSRF?** `esc()` në JavaScript dhe `{{ }}` në Blade; Eloquent me parametra; token-i CSRF në çdo POST, PUT, DELETE.

**Pse Laravel dhe jo PHP i thjeshtë?** Jep rrugët, middleware, validimin, ORM dhe migrations të gatshme dhe të testuara.

## 3. Ndryshime të vogla për ushtrim live

Provoji të gjitha para prezantimit dhe ktheji mbrapsht me `git checkout .`

### A. Shto një kategori të re daljesh (1 minutë)
`app/Models/Transaction.php`, te `CATEGORIES['expense']` shto `'Marketing'`. Menyja dhe validimi e marrin vetë.

### B. Ndrysho validimin (1 minutë)
`OrderController@store`, te `cod_amount` ndrysho `max:10000` në `max:500`. Provo me 600 dhe shiko mesazhin.

### C. Shto fushën "Email i marrësit" (5 minuta)
1. `php artisan make:migration add_recipient_email_to_orders`
2. Në `up()`: `Schema::table('orders', fn (Blueprint $table) => $table->string('recipient_email')->nullable());`
   Në `down()`: `Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('recipient_email'));`
3. `php artisan migrate`
4. `app/Models/Order.php`: shto `'recipient_email'` te `$fillable`.
5. `OrderController@store`: shto `'recipient_email' => ['nullable', 'email'],`
6. `resources/views/pages/porosite.blade.php`, brenda formularit:
   `<div class="field"><label for="o-email">Email i marrësit</label><input id="o-email" name="recipient_email" type="email"></div>`
7. `public/js/porosia.js`, te lista e tabelës "Shumat": `['Email i marrësit', esc(order.recipient_email)],`

### D. Hiq qasjen e një roli (1 minutë)
`config/pages.php`, te `raportet` hiq `'manager'`. Menaxheri nuk e sheh më faqen. Për ta mbyllur edhe API-në, hiqe edhe te `routes/api.php`.

### E. Shpjego një endpoint
Hap DevTools (F12), skeda Network, regjistro një porosi dhe trego kërkesën `POST /api/orders`: metodën, JSON-in e dërguar, kodin 201 dhe përgjigjen.

## 4. Demonstrimi (rreth 7 minuta)

1. **Klient:** regjistro porosi dhe trego koston që shfaqet para ruajtjes.
2. **Depoist:** prano kodin dhe ngarkoje te Liridon Morina.
3. **Korrier:** dorëzo një pako, refuzo një tjetër.
   Trego "Shitja dhe fitimi im".
4. **Menaxher i refuzimeve:** prano pakon nga korrieri, ndrysho madhësinë, pastaj vendos kthimin.
5. **Financier:** prano paratë në arkë, paguaj një barazim.
6. **Admin:** ndrysho tarifën e korrierit, pastaj trego Fitimin dhe Historikun.

Hap dy shfletues të ndryshëm (ose një dritare private) që të jesh i kyçur me dy role njëkohësisht.
