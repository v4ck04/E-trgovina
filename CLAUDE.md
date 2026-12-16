# CLAUDE.md: E-trgovina

Online prodavnica sa Stripe plaćanjem (test mod), studentski projekat (PMF praksa, decembar 2026). Tim od 3 člana, posao je podeljen na **Deo 1 / Deo 2 / Deo 3**. **Pun plan svakog dela je u `README.md`, sekcija „Podela posla”. Pročitaj je pre bilo kakvog rada.**

## Na početku sesije

1. Ako korisnik nije rekao koji deo radi, **pitaj ga** (Deo 2 ili Deo 3). Deo 1 je gotov.
2. Pročitaj u `README.md` sekciju svog dela i radi **samo** stavke tog dela, redom kojim su navedene. Ne diraj tuđi deo, osim malih izmena koje plan izričito traži (npr. link u `Layout.jsx`).
3. Proveri da okruženje radi: `docker compose ps`, `cd backend && php artisan test`. Ako `.env` ne postoji, prati „Pokretanje lokalno” iz README-a.
4. Deo 3 zavisi od tabela `orders`/`order_items` iz Dela 2 (`feature/porudzbine-model`). Ako još nisu na `main`-u (`git pull`), kaži to korisniku i počni od frontend dela ili podešavanja Stripe CLI-ja i Mailpit-a.

## Git tok (obavezan na praksi, mentor ga ocenjuje)

- **Nikad ne commit-uj i ne push-uj direktno na `main`.** Svaka stavka iz plana = jedan branch sa imenom iz README-a (npr. `feature/stripe-checkout`), napravljen od najnovijeg `main`-a:
  `git checkout main && git pull && git checkout -b feature/...`
- Mali, smisleni commit-ovi sa porukama na srpskom („Dodat endpoint za proveru plaćanja preko Stripe API-ja”).
- Pre commit-a proveri `git config user.email`: mora biti email korisnikovog GitHub naloga. Ako nije podešen, pitaj korisnika; ne izmišljaj.
- Pre push-a moraju da prođu: `php artisan test`, `vendor/bin/pint --test` (u `backend/`), `npm run lint` i `npm run build` (u `frontend/`).
- Push: `git push -u origin feature/...`. Zatim korisniku predloži naslov i opis PR-a (šta je urađeno, kako se testira, `Closes #N`). **PR otvara i spaja korisnik**, posle pregleda drugog člana tima. Ne spajaj PR sam.
- Nikad ne commit-uj `.env`, ključeve, `vendor/`, `node_modules/`.

## Struktura

- `backend/`: Laravel 13 API (PHP 8.3), Sanctum tokeni, MySQL. Rute u `routes/api.php`.
- `frontend/`: React 19 + Vite + React Router + Axios. API klijent: `src/api/client.js` (`errorMessage`, `validationErrors`), auth: `src/context/AuthContext.jsx`, cene: `src/utils/format.js`.
- `docker-compose.yml`: MySQL (3306), Mailpit (1025 SMTP / 8025 UI), phpMyAdmin (8080).
- `.claude/skills/laravel-api`: Laravel API smernice; koristi ih za backend.

## Komande

```bash
docker compose up -d                       # servisi
cd backend && php artisan serve            # API na :8000
cd backend && php artisan test             # testovi (SQLite u memoriji, ne dira MySQL)
cd backend && vendor/bin/pint              # formatiranje PHP-a
cd backend && php artisan migrate:fresh --seed   # reset baze (admin@example.com / password)
cd frontend && npm run dev                 # React na :5173
cd frontend && npm run lint && npm run build
```

## Konvencije koda (prati postojeći kod iz Dela 1)

- **Novac je uvek `integer` u centima** (`1999` = 19,99 EUR), i u bazi i u API-ju. Stripe `unit_amount` je isti broj. Nikad `float`.
- Valuta: `config('store.currency')`. Frontend URL: `config('store.frontend_url')`.
- Validacija u **Form Request** klasama (`app/Http/Requests/...`), odgovori kroz **API Resource** klase (`app/Http/Resources/...`). Kontroleri ostaju tanki; logika plaćanja ide u servis/akciju (`app/Services`, `app/Actions`).
- Admin rute: grupa `['auth:sanctum', 'admin']` sa prefiksom `admin`. Kupčeve rute: `auth:sanctum`; kupac sme da vidi samo svoje podatke.
- Sve poruke korisniku su **na srpskom (latinica)**, i u API greškama i u React-u.
- Novi modeli imaju factory. Svaka nova ruta ima **feature test** u `backend/tests/Feature/Api/` (`RefreshDatabase`, `actingAs`, `postJson`...).
- Frontend: stranice u `src/pages/` (admin u `src/pages/admin/`), stilovi su obične klase iz `src/index.css` (`btn`, `card`, `table`, `badge`, `alert`...). Bez novih UI biblioteka.

## Pravila za Stripe i integracije

- Stripe tajni ključ se koristi **samo u backend-u**; čita se iz `config('services.stripe.*')`, a ne direktno iz `env()` van config fajlova.
- **Porudžbina postaje `paid` samo posle provere kod Stripe-a** (retrieve sesije ili potpisan webhook), nikad zato što je frontend otvorio success stranicu.
- Označavanje kao plaćeno je **jedna idempotentna akcija** koju koriste i verify (Deo 2) i webhook (Deo 3).
- Cene za Checkout se uvek čitaju iz baze, nikad iz zahteva.
- Svaki poziv ka Stripe-u: timeout + `try/catch (\Stripe\Exception\ApiErrorException)` → 502 sa porukom „Plaćanje trenutno nije dostupno”. Aplikacija ne sme da vrati 500.
- U testovima se Stripe **mock-uje** (servis iz kontejnera zameni se mock-om ili fake klasom). Testovi nikad ne zovu pravi Stripe.
- Novu `.env` promenljivu uvek dodaj i u `backend/.env.example` (prazna vrednost + komentar gde se dobija) i u tabelu „Integracije” u README-u.

## Kada završiš stavku

1. Testovi i lint prolaze; ručno proveri tok u browseru ako je bilo UI izmena.
2. U `README.md` označi stavku kao urađenu u sekciji svog dela i dopuni tabelu „Tim” (ime i šta je urađeno).
3. Commit, push branch-a, pa korisniku predloži opis PR-a.
4. Objasni korisniku ukratko šta je napisano i zašto. Praksa traži da student razume svoj kod i ume da ga objasni mentoru.
