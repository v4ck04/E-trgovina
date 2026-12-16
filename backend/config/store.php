<?php

return [

    /*
    | Valuta prodavnice. Cene u bazi su u najmanjoj jedinici valute (centi),
    | pa se direktno mogu proslediti Stripe-u (Deo 2).
    */
    'currency' => env('STORE_CURRENCY', 'eur'),

    /*
    | Disk na koji se čuvaju slike proizvoda. Lokalno je to "public"
    | (storage/app/public). Bonus u Delu 3: prebaciti na "s3".
    */
    'images_disk' => env('STORE_IMAGES_DISK', 'public'),

    /*
    | Adresa React frontenda (koristi se za CORS i za Stripe success/cancel URL-ove).
    */
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

];
