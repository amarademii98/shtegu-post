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

**Si llogaritet fitimi?** Shuma që paguan marrësi i takon klientit. Fitimi = kosto e transportit + kosto e kthimeve + hyrjet e tjera − daljet (`ReportService@profit`).

**Si llogaritet barazimi?** Para të arkëtuara − transporti − kthimet (`SettlementService@calculate`). Porosia hyn vetëm kur postieri i ka dorëzuar paratë në arkë.

**Pse çmimi ruhet te porosia dhe jo vetëm te shablloni?** Që ndryshimi i shabllonit të mos i ndryshojë porositë e vjetra.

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
3. **Postier:** dorëzo një pako, refuzo një tjetër.
4. **Menaxher i refuzimeve:** ndrysho madhësinë, pastaj vendos kthimin.
5. **Financier:** prano paratë në arkë, paguaj një barazim.
6. **Admin:** trego Fitimin dhe Historikun.

Hap dy shfletues të ndryshëm (ose një dritare private) që të jesh i kyçur me dy role njëkohësisht.
