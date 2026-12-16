# E-trgovina: prodavnica sa online plaćanjem

Online prodavnica u kojoj kupac plaća karticom preko **Stripe Checkout-a (test mod)**. Ključni deo projekta je ispravan tok plaćanja: porudžbina postaje „plaćena” tek kada backend to proveri kod Stripe-a, a ne na osnovu samog povratka na „success” stranicu.

Projekat #1 sa PMF prakse (decembar 2026, W3 Lab).

| | |
|---|---|
| **Tim** | 3 člana, svaki radi jedan deo (vidi [Podela posla](#podela-posla)) |
| **Backend** | Laravel 13 (PHP 8.3+), REST API, Laravel Sanctum (prijava tokenom) |
| **Frontend** | React 19 + Vite + React Router + Axios |
| **Baza** | MySQL 8.4 |
| **Integracije** | Stripe (test mod), Mailpit (email u razvoju), S3 storage (bonus) |
| **Docker** | `docker-compose.yml` podiže MySQL, Mailpit i phpMyAdmin |

---

## Sadržaj

1. [Struktura repozitorijuma](#struktura-repozitorijuma)
2. [Pokretanje lokalno, korak po korak](#pokretanje-lokalno-korak-po-korak)
3. [Integracije](#integracije)
4. [Podela posla](#podela-posla)
   - [Deo 1: Osnova, katalog i admin proizvoda (GOTOVO)](#deo-1-osnova-katalog-i-admin-proizvoda-gotovo)
   - [Deo 2: Korpa, porudžbine i Stripe plaćanje](#deo-2-korpa-porudžbine-i-stripe-plaćanje)
   - [Deo 3: Admin porudžbina, webhook, refund i email](#deo-3-admin-porudžbina-webhook-refund-i-email)
5. [Kako da radiš svoj deo uz Claude Code](#kako-da-radiš-svoj-deo-uz-claude-code)
6. [Git pravila tima](#git-pravila-tima)
7. [API](#api-deo-1)
8. [Tim](#tim)

---

## Struktura repozitorijuma

```
E-trgovina/
├── backend/              Laravel API (http://localhost:8000/api)
│   ├── app/Http/Controllers/Api/         javni API (auth, katalog)
│   ├── app/Http/Controllers/Api/Admin/   admin API (zaštićen 'admin' middleware-om)
│   ├── app/Http/Requests/                validacija (Form Request klase)
│   ├── app/Http/Resources/               JSON izgled odgovora (API Resources)
│   ├── app/Models/                       User, Category, Product, Order, OrderItem
│   ├── config/store.php                  podešavanja prodavnice (valuta, disk za slike, frontend URL)
│   ├── database/                         migracije, factory-ji, seeder-i
│   ├── routes/api.php                    sve API rute
│   └── tests/Feature/Api/                testovi (php artisan test)
├── frontend/             React aplikacija (http://localhost:5173)
│   └── src/
│       ├── api/client.js                 Axios + token + obrada grešaka
│       ├── context/AuthContext.jsx       prijava/odjava, trenutni korisnik
│       ├── context/CartContext.jsx       korpa (čuva se u localStorage)
│       ├── components/                   Layout, ProtectedRoute, Pagination...
│       ├── pages/                        stranice za kupce
│       └── pages/admin/                  admin stranice
├── docker-compose.yml    MySQL + Mailpit + phpMyAdmin
├── CLAUDE.md             uputstvo za Claude Code (AI agent) za ovaj projekat
└── .claude/skills/       Laravel skill-ovi za Claude Code
```

---

## Pokretanje lokalno, korak po korak

### Potrebno

- **PHP 8.3+** i **Composer** ([getcomposer.org](https://getcomposer.org)); PHP ekstenzije: `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`
- **Node.js 20+** i npm
- **Docker Desktop** (preporučeno) ili lokalno instaliran MySQL 8
- **Git**

### 1. Kloniraj repozitorijum

```bash
git clone https://github.com/v4ck04/E-trgovina.git
cd E-trgovina
```

### 2. Pokreni servise (MySQL, Mailpit, phpMyAdmin)

```bash
docker compose up -d
docker compose ps        # sva tri servisa treba da budu "Up"
```

| Servis | Adresa | Pristup |
|---|---|---|
| MySQL | `127.0.0.1:3306` | baza `etrgovina`, korisnik `etrgovina` / `etrgovina` |
| phpMyAdmin | http://localhost:8080 | `root` / `root` |
| Mailpit | http://localhost:8025 | hvata sve emailove aplikacije |

**Bez Docker-a:** instaliraj MySQL 8, napravi bazu `etrgovina` i upiši svoje podatke (`DB_*`) u `backend/.env` u sledećem koraku.

### 3. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env          # Windows (PowerShell): copy .env.example .env
php artisan key:generate
php artisan migrate --seed    # tabele + admin nalog + kategorije + 12 test proizvoda
php artisan storage:link      # da slike proizvoda budu dostupne na /storage/...
php artisan serve             # http://localhost:8000
```

Email potvrde se šalju iz reda, pa u još jednom terminalu pokreni:

```bash
cd backend
php artisan queue:work        # posle izmene koda ili .env-a ga restartuj
```

### 4. Frontend (React), u novom terminalu

```bash
cd frontend
npm install
cp .env.example .env
npm run dev                   # http://localhost:5173
```

### 5. Prijava

| Uloga | Email | Lozinka |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| Kupac | `kupac@example.com` | `password` |

Ovi nalozi služe **samo za lokalni razvoj** (admin se menja preko `ADMIN_EMAIL` / `ADMIN_PASSWORD` u `.env`).

### Testovi i stil koda

```bash
cd backend
php artisan test              # svi testovi moraju da prolaze pre PR-a
vendor/bin/pint               # automatski sređuje stil PHP koda (PSR-12 / Laravel)

cd ../frontend
npm test                      # testovi logike korpe
npm run lint
npm run build
```

### Česti problemi

| Problem | Rešenje |
|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL ne radi: `docker compose up -d` i sačekaj ~10 s |
| Port 3306 je zauzet | Već imaš lokalni MySQL: ugasi ga ili promeni port u `docker-compose.yml` (npr. `"3307:3306"`) i `DB_PORT` |
| Slike se ne prikazuju | Pokreni `php artisan storage:link`, proveri da je `APP_URL=http://localhost:8000` |
| Email potvrda ne stiže | Pokreni `php artisan queue:work` i Mailpit (`docker compose up -d`). Bez Docker-a stavi `MAIL_MAILER=log` u `backend/.env`: email se tada upisuje u `storage/logs/laravel.log` |
| CORS greška u browseru | `FRONTEND_URL` u `backend/.env` mora tačno da odgovara adresi React-a (`http://localhost:5173`) |
| „Server trenutno nije dostupan” u aplikaciji | Backend ne radi (`php artisan serve`) ili je pogrešan `VITE_API_URL` u `frontend/.env` |

---

## Integracije

| Servis | Čemu služi | Kako se dobija / pokreće | `.env` promenljive (backend) | Ko radi |
|---|---|---|---|---|
| **MySQL** | Baza podataka | `docker compose up -d` | `DB_*` | Deo 1 ✅ |
| **Stripe (test mod)** | Plaćanje karticom preko Stripe Checkout stranice; backend proverava da li je plaćeno | Nalog na [dashboard.stripe.com](https://dashboard.stripe.com/register) (**bez kartice**), uključi *Test mode*, ključevi su u *Developers → API keys* | `STRIPE_KEY` (pk_test_...), `STRIPE_SECRET` (sk_test_...) | Deo 2 |
| **Stripe webhook** (bonus) | Stripe sam javlja backend-u da je plaćanje uspelo (`checkout.session.completed`) | [Stripe CLI](https://docs.stripe.com/stripe-cli): `stripe login`, pa `stripe listen --forward-to localhost:8000/api/webhooks/stripe` ispisuje `whsec_...` | `STRIPE_WEBHOOK_SECRET` | Deo 3 |
| **Mailpit** (bonus) | Hvata email potvrde u razvoju, ništa ne ide na pravu adresu | `docker compose up -d`, UI na http://localhost:8025 | `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025` | Deo 3 |
| **S3 storage** (bonus) | Slike proizvoda na S3-kompatibilnom storage-u (SeaweedFS) | Dodati servis u `docker-compose.yml` | `STORE_IMAGES_DISK=s3`, `AWS_*` | Deo 3 |

**Test kartice (Stripe):** `4242 4242 4242 4242` (uspešno plaćanje), `4000 0000 0000 9995` (odbijeno: nedovoljno sredstava). Datum: bilo koji u budućnosti, CVC: bilo koje 3 cifre.

**Pravila (iz uputstva prakse):**

- Ključevi **nikad** ne idu u Git. Prave vrednosti su samo u `.env` (u `.gitignore`), a u Git ide `.env.example` sa praznim vrednostima.
- Stripe se poziva **samo sa backend-a** (tajni ključ ne sme u React).
- Aplikacija ne sme da „pukne” kada Stripe ne radi: timeout, `try/catch`, smislena poruka korisniku.
- Ako slučajno commit-uješ ključ: odmah ga poništi (*Roll key* na Stripe-u) i javi mentoru.

---

## Podela posla

Projekat je podeljen na **3 dela**. Svaki član radi jedan deo na svojim branch-evima i spaja ga preko pull request-a.

```
 Deo 1 (gotovo)                 Deo 2                                Deo 3
 ─────────────                  ─────                                ─────
 auth, uloge          ──►       korpa, porudžbine,          ──►      admin porudžbina,
 katalog, kategorije            Stripe Checkout,                     webhook, refund,
 admin proizvoda                provera plaćanja                     email, status "poslato"
```

**Zajednički dogovori (važe za sve delove):**

- **Cene su u centima** (`integer`): `1999` = 19,99 EUR. Tako ih traži i Stripe (`unit_amount`). Nikad `float` za novac.
- Valuta: `config('store.currency')` (`eur`). Frontend formatira cenu sa `formatPrice()` iz `frontend/src/utils/format.js`.
- Izgled: tamno zelena tema. Boje, fontovi i zaobljenja su CSS promenljive na vrhu `frontend/src/index.css`, ikone su u `frontend/src/components/Icon.jsx`, a ilustracije u `frontend/public/images/`. Proizvod bez slike dobija ilustraciju svoje kategorije (`frontend/src/utils/categoryImage.js`).
- Statusi porudžbine (konstante u modelu `Order`, pravi ih Deo 2):

  | Status | Značenje | Ko postavlja |
  |---|---|---|
  | `pending` | čeka uplatu | Deo 2 (kod kreiranja Checkout sesije) |
  | `paid` | plaćeno, backend je proverio kod Stripe-a | Deo 2 (verify) i Deo 3 (webhook) |
  | `shipped` | poslato | Deo 3 (admin) |
  | `cancelled` | otkazano / sesija istekla | Deo 2 |
  | `refunded` | novac vraćen | Deo 3 (admin refund) |

- Admin rute idu pod `Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')`, kupčeve pod `auth:sanctum`.
- Odgovori se vraćaju kroz **API Resource** klase, validacija kroz **Form Request** klase, tekstovi za korisnika su **na srpskom**.
- Svaka nova funkcionalnost ima **feature test** u `backend/tests/Feature/Api/`. Stripe se u testovima **mock-uje** (testovi ne zovu pravi Stripe).

---

### Deo 1: Osnova, katalog i admin proizvoda (GOTOVO)

**Radi:** v4ck04 · **Branch:** `feature/deo-1-osnova-katalog-admin`

- [x] Repozitorijum, `.gitignore`, `.env.example`, `docker-compose.yml` (MySQL, Mailpit, phpMyAdmin)
- [x] Laravel 13 API + Sanctum token autentifikacija: registracija, prijava, odjava, `GET /api/auth/me`
- [x] Uloge `customer` / `admin`, middleware `admin`, seeder za admin i test kupca
- [x] Kategorije i proizvodi (migracije, modeli, factory-ji, seeder sa 12 proizvoda)
- [x] Javni katalog: lista sa pretragom, filterom po kategoriji i paginacijom; detalj proizvoda po slug-u
- [x] Admin CRUD proizvoda sa upload-om slike, sakrivanje proizvoda (`is_active`), admin CRUD kategorija
- [x] React: layout, prijava/registracija, katalog, detalj proizvoda, admin proizvodi i kategorije
- [x] 26 feature testova (auth, katalog, admin)

---

### Deo 2: Korpa, porudžbine i Stripe plaćanje

**Radi:** Mihajlo Stojanovic ([@djstojke](https://github.com/djstojke)) · Ovo je **MVP integracija** projekta: bez ovoga projekat ne prolazi.

**Cilj:** kupac stavi proizvode u korpu, plati na Stripe Checkout stranici (test mod), a backend porudžbinu označi kao `paid` **tek kada od Stripe API-ja proveri** da je sesija plaćena.

#### Redosled rada (svaka stavka je jedan branch i jedan PR)

1. ✅ **`feature/porudzbine-model`** (GOTOVO; uradi **prvo i odmah**, jer Deo 3 zavisi od ovoga)
   - Migracija `orders`: `id`, `user_id` (FK), `status` (string, podrazumevano `pending`), `total` (unsigned int, centi), `currency` (string 3), `stripe_session_id` (nullable, unique), `stripe_payment_intent_id` (nullable), `paid_at` (nullable timestamp), `timestamps`
   - Migracija `order_items`: `id`, `order_id` (FK, cascade), `product_id` (nullable FK, `nullOnDelete`), `product_name` (string, kopija naziva u trenutku kupovine), `unit_price` (centi), `quantity`, `subtotal` (centi), `timestamps`
   - Modeli `Order` (konstante `STATUS_PENDING`, `STATUS_PAID`, `STATUS_SHIPPED`, `STATUS_CANCELLED`, `STATUS_REFUNDED`; relacije `user()`, `items()`) i `OrderItem`, plus factory-ji
   - Event `App\Events\OrderPaid` (prima `Order`). Deo 3 kači listener za email.
   - `OrderResource` i `OrderItemResource`

2. ✅ **`feature/korpa`** (GOTOVO): korpa na frontendu
   - `frontend/src/context/CartContext.jsx`: stavke `{ product_id, name, price, quantity, image_url }` u `localStorage`; funkcije `add`, `updateQuantity`, `remove`, `clear`, `total`, `count`
   - Dugme „Dodaj u korpu” na `ProductDetailPage.jsx` (mesto je označeno komentarom); onemogućeno kada je `stock === 0`
   - Stranica `/cart` (`CartPage.jsx`): tabela stavki, promena količine, brisanje, ukupno, dugme „Plati”. Link „Korpa (n)” u `Layout.jsx`.
   - Logika korpe je u `frontend/src/utils/cart.js`, a testovi u `cart.test.js` (`npm test`).

3. ✅ **`feature/stripe-checkout`** (GOTOVO): kreiranje plaćanja
   - `composer require stripe/stripe-php`; `config/services.php` → `'stripe' => ['key' => env('STRIPE_KEY'), 'secret' => env('STRIPE_SECRET'), 'webhook_secret' => env('STRIPE_WEBHOOK_SECRET')]`
   - Servis `App\Services\StripeCheckoutService` (registrovan u kontejneru da bi se u testovima zamenio mock-om), sa timeout-om na HTTP pozive
   - `POST /api/checkout` (auth): telo `{ items: [{ product_id, quantity }] }`
     - **Cene se uzimaju iz baze, ne sa frontenda** (kupac ne sme sam da odredi cenu)
     - Proveriti da je proizvod aktivan i da ima dovoljno na stanju (422 ako nema)
     - U transakciji napraviti `Order` (`pending`) + `OrderItem`-e
     - Napraviti Stripe Checkout Session: `mode=payment`, `line_items` sa `price_data` (`currency`, `unit_amount` u centima, `product_data.name`), `client_reference_id` = id porudžbine, `metadata.order_id`, `customer_email`
     - `success_url` = `FRONTEND_URL/checkout/success?session_id={CHECKOUT_SESSION_ID}`, `cancel_url` = `FRONTEND_URL/cart`
     - Sačuvati `stripe_session_id` na porudžbini; vratiti `{ url }`. Frontend radi `window.location.href = url`.
     - Ako Stripe ne radi ili ključ ne valja: uhvatiti `Stripe\Exception\ApiErrorException`, vratiti 502 sa porukom „Plaćanje trenutno nije dostupno”
   - Napraviti **jednu** metodu koja označava porudžbinu kao plaćenu, npr. `App\Actions\MarkOrderAsPaid` (ili metoda u servisu): ako je već `paid`, ne radi ništa (**idempotentno**); inače u transakciji postavi `paid`, `paid_at`, `stripe_payment_intent_id`, smanji `stock` proizvoda i dispatch-uj `OrderPaid`. **Istu metodu koristi webhook iz Dela 3.**

4. ✅ **`feature/provera-placanja`** (GOTOVO): **najvažniji deo projekta**
   - `GET /api/checkout/verify?session_id=...` (auth):
     - Pronaći porudžbinu po `stripe_session_id` **i** `user_id` trenutnog korisnika (404 inače)
     - Preuzeti sesiju sa Stripe-a: `$stripe->checkout->sessions->retrieve($sessionId)`
     - Tek ako je `payment_status === 'paid'`: pozvati `MarkOrderAsPaid`
     - Vratiti `OrderResource`
   - Stranica `/checkout/success` (`CheckoutSuccessPage.jsx`): čita `session_id` iz URL-a, zove `verify`, prikazuje „Plaćanje uspešno, porudžbina #N” ili „Plaćanje nije potvrđeno”; prazni korpu tek kada je potvrđeno
   - Napomena: sama poseta `/checkout/success` **ne sme** da označi porudžbinu kao plaćenu

5. ✅ **`feature/moje-porudzbine`** (GOTOVO)
   - `GET /api/orders` i `GET /api/orders/{order}` (auth, kupac vidi **samo svoje**, 403/404 za tuđe)
   - Stranica `/orders` (`MyOrdersPage.jsx`): lista porudžbina sa statusom, datumom, ukupnim iznosom; link „Moje porudžbine” u `Layout.jsx`

#### Testovi koje Deo 2 mora da ima

- Checkout pravi `pending` porudžbinu sa cenama iz baze (cena poslata sa frontenda se ignoriše)
- Checkout odbija neaktivan proizvod i količinu veću od stanja
- Verify sa sesijom koja **nije** plaćena ne menja status; sa plaćenom menja u `paid` i smanjuje stanje
- Verify pozvan dva puta ne smanjuje stanje dva puta
- Kupac ne može da vidi tuđu porudžbinu
- Stripe greška vraća 502, a ne 500

#### Gotovo je kada

Kupac se prijavi → doda 2 proizvoda u korpu → plati karticom `4242 4242 4242 4242` → vrati se na `/checkout/success` → vidi „Plaćanje uspešno” → u bazi je porudžbina `paid`, a stanje proizvoda je smanjeno. Odustajanje na Stripe stranici ostavlja porudžbinu `pending`.

---

### Deo 3: Admin porudžbina, webhook, refund i email

**Radi:** Darko Stevic ([@DarkoStevic](https://github.com/DarkoStevic)) · Počinje kada je spojen PR `feature/porudzbine-model` iz Dela 2 (tabele i model `Order`). Do tada može da radi frontend admin stranice sa lažnim podacima i da podesi Stripe CLI i Mailpit.

**Cilj:** administrator vidi i obrađuje porudžbine; Stripe sam javlja backend-u kada je plaćanje uspelo (webhook); admin može da vrati novac; kupac dobija email potvrdu.

#### Redosled rada (svaka stavka je jedan branch i jedan PR)

1. ✅ **`feature/admin-porudzbine`** (GOTOVO): MVP stavka „Admin pregled porudžbina sa statusima”
   - `GET /api/admin/orders`: paginacija, filter `?status=paid`, pretraga po emailu kupca; uz kupca i broj stavki
   - `GET /api/admin/orders/{order}`: detalj sa stavkama i kupcem
   - `PATCH /api/admin/orders/{order}/status` sa `{ status: "shipped" }`: dozvoljeno **samo** iz `paid` u `shipped` (422 inače)
   - React: `pages/admin/AdminOrdersPage.jsx` (tabela, filter po statusu, obojeni bedževi statusa) i `AdminOrderDetailPage.jsx` (stavke, kupac, dugmad „Označi kao poslato” i „Vrati novac”); link „Admin: porudžbine” u `Layout.jsx`

2. ✅ **`feature/stripe-webhook`** (bonus, GOTOVO)
   - Ruta `POST /api/webhooks/stripe` **bez** `auth` middleware-a (Stripe nije ulogovan korisnik)
   - **Provera potpisa:** `Stripe\Webhook::constructEvent($payload, $request->header('Stripe-Signature'), config('services.stripe.webhook_secret'))`; pogrešan potpis daje 400
   - **Idempotentnost:** tabela `stripe_events` (`id`, `stripe_event_id` unique, `type`, `processed_at`). Ako je događaj već obrađen, vrati 200 i ne radi ništa (isti događaj stigne dva puta → ne obradi ga dvaput)
   - Za `checkout.session.completed` sa `payment_status === 'paid'`: nađi porudžbinu po `stripe_session_id` i pozovi **istu** `MarkOrderAsPaid` akciju iz Dela 2
   - Lokalno: `stripe listen --forward-to localhost:8000/api/webhooks/stripe`, a ispisani `whsec_...` upiši u `STRIPE_WEBHOOK_SECRET`
   - Ako `STRIPE_WEBHOOK_SECRET` nije podešen, webhook odbija sve zahteve (503), jer bi sa praznim ključem svako mogao da lažira uplatu

3. ✅ **`feature/refund`** (bonus, GOTOVO)
   - `POST /api/admin/orders/{order}/refund`: dozvoljeno za `paid` i `shipped`; `$stripe->refunds->create(['payment_intent' => $order->stripe_payment_intent_id])`; status `refunded`; vrati proizvode na stanje
   - Stripe greška → 502 sa porukom, status ostaje nepromenjen

4. ✅ **`feature/email-potvrda`** (bonus, GOTOVO)
   - Mailable `App\Mail\OrderPaidMail` (Markdown šablon na srpskom: broj porudžbine, stavke, ukupno)
   - Listener na `App\Events\OrderPaid` šalje email kupcu; proveriti u Mailpit-u (http://localhost:8025)
   - Listener ide kroz red (`ShouldQueue`), da greška mejl servera ne bi kupcu prikazala neuspelo plaćanje

5. **`feature/s3-slike`** (bonus, opciono)
   - SeaweedFS u `docker-compose.yml`, `composer require league/flysystem-aws-s3-v3`, `STORE_IMAGES_DISK=s3`. Kod za slike u Delu 1 već čita disk iz `config('store.images_disk')`, pa ne treba menjati kontroler.

#### Testovi koje Deo 3 mora da ima

- Kupac ne može da pristupi admin porudžbinama (403)
- Status se menja samo `paid → shipped`
- Webhook sa pogrešnim potpisom vraća 400; isti događaj poslat dva puta obradi se jednom
- Refund menja status u `refunded` i vraća stanje (Stripe mock-ovan)
- Email se šalje kada se dispatch-uje `OrderPaid` (`Mail::fake()`)

#### Gotovo je kada

Admin u listi vidi porudžbinu koju je kupac upravo platio (status `paid`) → otvori je → klikne „Označi kao poslato” → status je `shipped`. Uz pokrenut `stripe listen`, porudžbina postaje `paid` i kada kupac zatvori tab pre povratka na sajt. Refund vraća novac (vidi se u Stripe dashboard-u) i status je `refunded`.

---

## Kako da radiš svoj deo uz Claude Code

U repozitorijumu postoji `CLAUDE.md`: Claude Code ga automatski čita i iz njega zna strukturu projekta, pravila i tačan plan za Deo 2 i Deo 3 (iz ovog README-a). U `.claude/skills/` su i Laravel skill-ovi (npr. `laravel-api`).

```bash
git clone https://github.com/v4ck04/E-trgovina.git
cd E-trgovina
# uradi korake iz "Pokretanje lokalno" iznad, pa:
claude
```

Prva poruka agentu, na primer:

> Ja radim **Deo 2** iz README-a. Počni od prve stavke (`feature/porudzbine-model`).

ili

> Ja radim **Deo 3** iz README-a. Počni od `feature/admin-porudzbine`.

Agent pravi branch, piše kod i testove, pokreće `php artisan test`, commit-uje i push-uje branch. **Pull request otvaraš i spajaš ti**, posle pregleda drugog člana tima. Pravila prakse važe i ovde: pročitaj kod koji je agent napisao i razumi ga, jer mentor može da te pita za bilo koji deo.

Bez Claude Code-a (Cursor, Copilot): daj agentu ovaj README i `CLAUDE.md` kao kontekst i radi stavku po stavku.

---

## Git pravila tima

(Iz Git i GitHub vodiča prakse.)

- **Na `main` se ne push-uje direktno.** Svaka celina: novi branch → commit-ovi → push → pull request → pregled drugog člana → merge.
- Pre novog branch-a: `git checkout main && git pull`
- Imena branch-eva: `feature/...`, `fix/...`, `chore/...`, `docs/...`
- Commit poruke na srpskom i opisne („Dodata provera plaćanja preko Stripe API-ja”, a ne „fix”).
- PR: jedna celina, opis (šta je urađeno, kako se testira, screenshot za UI), `Closes #N` ako postoji issue.
- Pre PR-a: `php artisan test`, `vendor/bin/pint`, `npm run lint` i `npm run build` prolaze.
- Commit email mora da odgovara tvom GitHub nalogu (`git config user.email`), inače mentor ne vidi tvoj doprinos.
- `.env`, `vendor/`, `node_modules/` nikad ne idu u Git.

---

## API (Deo 1)

Bazni URL: `http://localhost:8000/api`. Zaštićene rute traže header `Authorization: Bearer <token>`.

| Metod | Ruta | Pristup | Opis |
|---|---|---|---|
| POST | `/auth/register` | javno | `{ name, email, password, password_confirmation }` → `{ user, token }` |
| POST | `/auth/login` | javno | `{ email, password }` → `{ user, token }` |
| GET | `/auth/me` | prijavljen | trenutni korisnik |
| POST | `/auth/logout` | prijavljen | poništava token |
| GET | `/categories` | javno | sve kategorije |
| GET | `/products` | javno | aktivni proizvodi; `?search=`, `?category=<slug>`, `?page=`, `?per_page=` (max 48) |
| GET | `/products/{slug}` | javno | detalj aktivnog proizvoda |
| GET | `/admin/products` | admin | svi proizvodi (i sakriveni); `?search=` |
| POST | `/admin/products` | admin | `multipart/form-data`: `name`, `description`, `price` (centi, min 50), `stock`, `category_id`, `is_active`, `image` |
| GET | `/admin/products/{id}` | admin | detalj |
| PUT | `/admin/products/{id}` | admin | izmena; sa slikom: `POST` + `_method=PUT`; `remove_image=1` briše sliku |
| DELETE | `/admin/products/{id}` | admin | brisanje (briše i sliku) |
| GET | `/admin/categories` | admin | kategorije sa brojem proizvoda |
| POST / PUT / DELETE | `/admin/categories/{id}` | admin | `{ name }`; brisanje ostavlja proizvode bez kategorije |

Primer proizvoda u odgovoru:

```json
{
  "id": 1,
  "name": "Pamučna majica",
  "slug": "pamucna-majica",
  "description": "Udobna majica od 100% pamuka...",
  "price": 1499,
  "currency": "eur",
  "stock": 40,
  "is_active": true,
  "image_url": "http://localhost:8000/storage/products/abc.jpg",
  "category": { "id": 1, "name": "Odeća", "slug": "odeca" }
}
```

### API (Deo 2)

| Metod | Ruta | Pristup | Opis |
|---|---|---|---|
| POST | `/checkout` | prijavljen | `{ items: [{ product_id, quantity }] }` → `{ url }` (Stripe stranica za plaćanje). 422 ako proizvod nije dostupan ili nema dovoljno na stanju, 502 ako Stripe ne radi |
| GET | `/checkout/verify?session_id=` | prijavljen | backend proverava sesiju kod Stripe-a i vraća porudžbinu (`paid` samo ako je Stripe potvrdio uplatu). 404 za tuđu ili nepostojeću sesiju, 502 ako Stripe ne radi |
| GET | `/orders` | prijavljen | porudžbine prijavljenog kupca, najnovije prve; `?page=` (10 po strani) |
| GET | `/orders/{id}` | prijavljen | porudžbina sa stavkama; 404 za tuđu ili nepostojeću |

### API (Deo 3)

| Metod | Ruta | Pristup | Opis |
|---|---|---|---|
| GET | `/admin/orders` | admin | sve porudžbine sa kupcem, najnovije prve; `?status=`, `?search=` (email kupca), `?page=` (20 po strani) |
| GET | `/admin/orders/{id}` | admin | porudžbina sa kupcem i stavkama |
| PATCH | `/admin/orders/{id}/status` | admin | `{ status: "shipped" }`; dozvoljeno samo za plaćenu porudžbinu, inače 422 |
| POST | `/admin/orders/{id}/refund` | admin | vraća ceo iznos preko Stripe-a, status `refunded`, proizvodi se vraćaju na stanje. Samo za `paid` i `shipped` (inače 422), 502 ako Stripe odbije ili ne radi |
| POST | `/webhooks/stripe` | Stripe (potpis) | `checkout.session.completed` označava porudžbinu kao plaćenu; isti događaj se obrađuje jednom. 400 za neispravan potpis |

---

## Tim

| Član | GitHub | Deo | Šta je radio |
|---|---|---|---|
| _[ime i prezime]_ | [@v4ck04](https://github.com/v4ck04) | Deo 1 | Osnova projekta, Docker, autentifikacija i uloge, katalog, kategorije, admin proizvoda |
| Mihajlo Stojanovic | [@djstojke](https://github.com/djstojke) | Deo 2 | Model i tabele porudžbina (`Order`, `OrderItem`), event `OrderPaid`, API Resource klase porudžbine; korpa na frontendu; Stripe Checkout (`POST /api/checkout`) i akcija `MarkOrderAsPaid`; provera plaćanja (`GET /api/checkout/verify`); stranica „Moje porudžbine” |
| Darko Stevic | [@DarkoStevic](https://github.com/DarkoStevic) | Deo 3 | Admin porudžbina, Stripe webhook, refund, email potvrda |

**Mentor:** Đorđe Zubac ([@djordje41](https://github.com/djordje41)) · **Zamenik mentora:** Nemanja Lazarević ([@Code028](https://github.com/Code028))
