<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\StripeCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\ApiRequestor;
use Stripe\Exception\ApiErrorException;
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

    public function test_refund_is_sent_for_whole_payment(): void
    {
        $order = Order::factory()->paid()->create(['stripe_payment_intent_id' => 'pi_test_123']);

        $http = $this->refund($order, '{"id":"re_1","object":"refund","status":"succeeded"}');

        $this->assertSame('https://api.stripe.com/v1/refunds', $http->url);
        // Bez "amount": Stripe tada vraća ceo iznos.
        $this->assertEquals([
            'payment_intent' => 'pi_test_123',
            'metadata' => ['order_id' => (string) $order->id],
        ], $http->params);
    }

    public function test_already_refunded_payment_counts_as_refunded(): void
    {
        $http = $this->refund(
            Order::factory()->paid()->create(),
            '{"error":{"type":"invalid_request_error","code":"charge_already_refunded","message":"x"}}',
            400,
        );

        $this->assertSame('https://api.stripe.com/v1/refunds', $http->url);
    }

    #[DataProvider('failedRefunds')]
    public function test_failed_refund_throws(string $body, int $status): void
    {
        $this->expectException(ApiErrorException::class);

        $this->refund(Order::factory()->paid()->create(), $body, $status);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function failedRefunds(): array
    {
        return [
            'Stripe odbija zahtev' => ['{"error":{"type":"invalid_request_error","code":"resource_missing","message":"x"}}', 404],
            'refund sa statusom failed' => ['{"id":"re_1","object":"refund","status":"failed"}', 200],
        ];
    }

    private function refund(Order $order, string $body, int $status = 200): ClientInterface
    {
        $http = $this->fakeHttpClient($body, $status);
        ApiRequestor::setHttpClient($http);
        (new StripeCheckoutService(new StripeClient('sk_test_lazni')))->refund($order);

        return $http;
    }

    private function fakeHttpClient(
        string $body = '{"id":"cs_test_123","object":"checkout.session"}',
        int $status = 200,
    ): ClientInterface {
        return new class($body, $status) implements ClientInterface
        {
            public function __construct(private string $body, private int $status) {}

            public string $method;

            public string $url;

            /** @var array<string, mixed> */
            public array $params;

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->method = $method;
                $this->url = $absUrl;
                $this->params = $params;

                return [$this->body, $this->status, []];
            }
        };
    }
}
