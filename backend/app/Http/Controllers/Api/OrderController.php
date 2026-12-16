<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Porudžbine prijavljenog kupca. Svaki upit je ograničen na njegov user_id.
 */
class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->withCount('items')
            ->latest()
            ->latest('id') // isti redosled i kada su dve porudžbine napravljene u istoj sekundi
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, int $order): OrderResource
    {
        $found = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->find($order);

        // 404 i za tuđu porudžbinu: kupac ne treba da sazna ni da ona postoji.
        abort_unless($found !== null, Response::HTTP_NOT_FOUND, 'Porudžbina nije pronađena.');

        return new OrderResource($found);
    }
}
