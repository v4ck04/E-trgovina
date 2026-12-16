<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\MarkOrderAsRefunded;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexOrderRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\StripeCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;

/**
 * Admin pregled porudžbina svih kupaca.
 */
class OrderController extends Controller
{
    public function index(IndexOrderRequest $request): AnonymousResourceCollection
    {
        $status = $request->validated('status');
        $search = $request->validated('search');

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search, fn ($query) => $query->whereHas(
                'user',
                fn ($user) => $user->where('email', 'like', "%{$search}%"),
            ))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['user', 'items']));
    }

    /**
     * Jedina ručna promena statusa je paid -> shipped.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        // Uslov je u samom UPDATE-u: ako je status u međuvremenu promenjen
        // (npr. refund iz drugog taba), ne menja se nijedan red.
        $updated = Order::whereKey($order->id)
            ->where('status', Order::STATUS_PAID)
            ->update(['status' => $request->validated('status')]);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'status' => 'Samo plaćena porudžbina može da se označi kao poslata.',
            ]);
        }

        return new OrderResource($order->refresh()->load(['user', 'items']));
    }

    /**
     * Vraća novac kupcu. Status se menja tek kada Stripe potvrdi refund.
     */
    public function refund(
        Order $order,
        StripeCheckoutService $stripe,
        MarkOrderAsRefunded $markOrderAsRefunded,
    ): OrderResource|JsonResponse {
        if (! $order->isRefundable() || blank($order->stripe_payment_intent_id)) {
            throw ValidationException::withMessages([
                'status' => 'Novac može da se vrati samo za plaćenu ili poslatu porudžbinu.',
            ]);
        }

        try {
            $stripe->refund($order);
        } catch (ApiErrorException $exception) {
            report($exception);

            return response()->json(
                ['message' => 'Vraćanje novca nije uspelo. Status porudžbine nije promenjen, pokušajte ponovo.'],
                Response::HTTP_BAD_GATEWAY,
            );
        }

        return new OrderResource($markOrderAsRefunded->handle($order)->load(['user', 'items']));
    }
}
