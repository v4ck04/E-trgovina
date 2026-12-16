<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderItem */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id, // null ako je proizvod obrisan
            'product_name' => $this->product_name,
            'unit_price' => $this->unit_price, // u centima
            'quantity' => $this->quantity,
            'subtotal' => $this->subtotal, // u centima
        ];
    }
}
