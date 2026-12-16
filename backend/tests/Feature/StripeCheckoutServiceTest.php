<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\StripeCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\StripeClient;
use Tests\TestCase;

/**
 * Proverava šta tačno šaljemo Stripe-u. HTTP klijent je lažan, pa zahtev ne napušta računar.
 */
class StripeCheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    public function test_session_is_created_from_order_items(): void
    {
        config(['store.frontend_url' => 'http://localhost:5173/']);
        $user = User::factory()->create(['email' => 'kupac@example.com']);
        $order = Order::factory()->for($user)->create(['currency' => 'eur', 'total' => 2998]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Majica',
            'unit_price' => 1499,
            'quantity' => 2,
        ]);

        $http = $this->fakeHttpClient();
        ApiRequestor::setHttpClient($http);
        $session = (new StripeCheckoutService(new StripeClient('sk_test_lazni')))->createSession($order);

        $this->assertSame('cs_test_123', $session->id);
        $this->assertSame('post', $http->method);
        $this->assertSame('https://api.stripe.com/v1/checkout/sessions', $http->url);
        $this->assertEquals([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'line_items' => [[
                'quantity' => 2,
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => 1499,
                    'product_data' => ['name' => 'Majica'],
                ],
            ]],
            'client_reference_id' => (string) $order->id,
            'metadata' => ['order_id' => (string) $order->id],
            'customer_email' => 'kupac@example.com',
            'success_url' => 'http://localhost:5173/checkout/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => 'http://localhost:5173/cart',
        ], $http->params);
    }

    private function fakeHttpClient(): ClientInterface
    {
        return new class implements ClientInterface
        {
            public string $method;

            public string $url;

            /** @var array<string, mixed> */
            public array $params;

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->method = $method;
                $this->url = $absUrl;
                $this->params = $params;

                return ['{"id":"cs_test_123","object":"checkout.session"}', 200, []];
            }
        };
    }
}
