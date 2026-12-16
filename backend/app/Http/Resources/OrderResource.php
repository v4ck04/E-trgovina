<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Stripe ID-jevi (sesija, payment intent) se namerno ne vraćaju: frontend-u ne trebaju.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total' => $this->total, // u centima
            'currency' => $this->currency,
            'paid_at' => $this->paid_at?->toIso8601String(),
            // Samo ako je u kontroleru urađeno load('items') / withCount('items'),
            // da ne bi bilo dodatnih upita za svaku porudžbinu u listi.
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->whenCounted('items'),
            'user' => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
