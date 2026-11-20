@php
    $drawerTotal = $drawerItems->sum(fn ($item) => $item->product ? $item->product->price * $item->quantity : 0);
@endphp

<div class="drawer-body">

    @forelse ($drawerItems as $item)

        @if ($item->product)

            <div class="drawer-item" style="--i: {{ $loop->index }}">

                <a href="{{ route('product.show', $item->product->id) }}" class="drawer-thumb">
                    <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}">
                </a>

                <div class="drawer-info">
                    <a href="{{ route('product.show', $item->product->id) }}">
                        {{ $item->product->name }}
                    </a>
                    <span>{{ $item->quantity }} × Rs. {{ number_format($item->product->price) }}</span>
                </div>

                <strong>Rs. {{ number_format($item->product->price * $item->quantity) }}</strong>

            </div>

        @endif

    @empty

        <div class="drawer-empty">
            <x-icon name="cart" :size="44" :stroke="1.2" />
            <p>Your cart is empty</p>
            <a href="{{ route('product.page') }}">Browse products</a>
        </div>

    @endforelse

</div>

@if ($drawerItems->isNotEmpty())

    <div class="drawer-footer">

        <div class="drawer-total">
            <span>Subtotal</span>
            <strong>Rs. {{ number_format($drawerTotal) }}</strong>
        </div>

        <a href="{{ route('cart.page') }}" class="drawer-checkout">
            View Cart &amp; Checkout
        </a>

        <button type="button" class="drawer-continue" data-drawer-close>
            Continue Shopping
        </button>

    </div>

@endif
