# Postman, sistem për postën e shpejtë

Sistem për menaxhimin e postës së shpejtë: porosi, depo, dërgesa, refuzime, barazime financiare dhe fitimi i kompanisë.
Projekt final në lëndën *Programim i Ueb Aplikacioneve*.

**Teknologjitë:** HTML5, CSS3, JavaScript (Fetch), PHP 8.2+, Laravel 12, MySQL, REST API / JSON.

## Instalimi me XAMPP (Windows)

1. Nise **MySQL** në XAMPP Control Panel. Duhet PHP 8.2 ose më i ri.
2. Kliko dy herë `instalo.bat` dhe prit mesazhin "Instalimi perfundoi". Krijon databazën `posta_shpejt` me të dhënat demonstruese. Nëse e hap përsëri, databaza kthehet në gjendjen fillestare.
3. Kliko dy herë `nis.bat`. Ai shton vetë edhe ndryshimet e reja në databazë, pa fshirë të dhëna. Aplikacioni hapet në <http://127.0.0.1:8000>.

**Shumë të dhëna për testim:** instalimi i ri i ka brenda. Për një databazë ekzistuese, hap `shto-te-dhena.bat`; ai shton 20 korrierë gjithsej, 10 klientë dhe mbi 1.100 porosi pa fshirë asgjë.

Me terminal (çdo sistem):

```bash
composer install            # vetëm nëse mungon dosja vendor
cp .env.example .env        # vendos DB_USERNAME dhe DB_PASSWORD
php artisan key:generate
php artisan migrate --seed --force
php artisan serve
```

Për t'i rikthyer të dhënat fillestare: `php artisan migrate:fresh --seed`

## Llogaritë demonstruese

Fjalëkalimi për të gjitha: `password`

| Roli | Email | Puna kryesore |
|---|---|---|
| Administrator | admin@shtegu.test | Gjithçka, përfshirë stafin |
| Menaxher | menaxher@shtegu.test | Klientët, shabllonet, tarifat e korrierëve, fitimi, historiku |
| Menaxher i refuzimeve | refuzime@shtegu.test | Pranon refuzimet nga korrierët, vendos dhe i kthen; sheh vetëm pakot e refuzuara |
| Financier | financier@shtegu.test | Barazimet, arka, hyrjet dhe daljet, fitimi |
| Depoist | depo@shtegu.test | Pranimi i pakove dhe ngarkimi te korrieri |
| Korrier | postier@shtegu.test, postier2@shtegu.test | Dorëzimi ose refuzimi, shitja ditore dhe fitimi i vet |
| Support | support@shtegu.test | Kërkesat për ndihmë, korrigjimi i marrësit dhe i çmimit |
| Klient | klient@shtegu.test, klient2@shtegu.test, klient3@shtegu.test | Porositë, barazimi, kthimet |

## Struktura

```
app/Enums          Rolet dhe gjendjet e porosisë me kalimet e lejuara
app/Http           Controllers (API dhe faqe) dhe middleware
app/Models         Modelet Eloquent; Concerns/RecordsHistory ruan historikun
app/Services       Logjika: çmimi, porosia, barazimi, korrierët, fitimi, barkodi
config/pages.php   Ekranet dhe rolet që i shohin
database           Migrations dhe të dhënat demonstruese
public/js, css     FrontEnd-i: një skedar JavaScript për ekran, app.js i përbashkët
resources/views    HTML (Blade)
routes/api.php     REST API me rolet
tests              Testet automatike
```

## Testet

```bash
php artisan test
```

Testet përdorin SQLite në memorie dhe nuk e prekin databazën MySQL.

## Git dhe GitHub

Dosja `vendor` dhe skedari `.env` nuk ngarkohen në GitHub (shih `.gitignore`).

```bash
git init
git add .
git commit -m "Versioni i parë i projektit"
git branch -M main
git remote add origin https://github.com/amarademii98/shtegu-post.git
git push -u origin main
```

Secili anëtar i grupit duhet të bëjë commit me llogarinë e vet, që kontributi të shihet.
