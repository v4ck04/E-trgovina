{{-- Layout umesto <x-mail::message>, da logo vodi na prodavnicu, a ne na adresu API-ja. --}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('store.frontend_url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

# Hvala na kupovini!

Primili smo uplatu za porudžbinu **#{{ $order->id }}**.

<x-mail::table>
| Proizvod | Količina | Ukupno |
| :------- | :------: | -----: |
@foreach ($items as $item)
| {{ str_replace('|', '\|', $item->product_name) }} | {{ $item->quantity }} | {{ $price($item->subtotal) }} |
@endforeach
| **Ukupno plaćeno** | | **{{ $price($order->total) }}** |
</x-mail::table>

<x-mail::button :url="$ordersUrl">
Moje porudžbine
</x-mail::button>

Pozdrav,<br>
{{ config('app.name') }}

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('app.name') }}. Sva prava zadržana.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
