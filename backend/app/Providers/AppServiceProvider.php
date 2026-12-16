<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Stripe\ApiRequestor;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StripeClient::class, function () {
            // Podrazumevano se čeka do 80 s. Kupac ne sme toliko da čeka ako Stripe ne radi.
            $http = new CurlClient;
            $http->setConnectTimeout(5);
            $http->setTimeout(10);
            ApiRequestor::setHttpClient($http);

            // Prazan ključ postaje null: tada poziv baca ApiErrorException (502), a ne grešku 500.
            return new StripeClient(['api_key' => config('services.stripe.secret') ?: null]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
