<section class="panel delivery-card">

    <div class="panel-head">
        <h2>Delivery Information</h2>
    </div>

    @if ($order->has_delivery_details)

        <div class="delivery-grid">

            <div class="delivery-item">
                <span>Full Name</span>
                <strong>{{ $order->contact_name }}</strong>
            </div>

            <div class="delivery-item">
                <span>Email</span>
                <strong>{{ $order->contact_email }}</strong>
            </div>

            <div class="delivery-item">
                <span>Phone</span>
                <strong>{{ $order->phone }}</strong>
            </div>

            <div class="delivery-item">
                <span>Payment Method</span>
                <strong>{{ $order->payment_method_label ?? '—' }}</strong>
            </div>

            <div class="delivery-item wide">
                <span>Delivery Address</span>
                <strong class="multiline">{{ $order->address }}</strong>
            </div>

            <div class="delivery-item">
                <span>City</span>
                <strong>{{ $order->city }}</strong>
            </div>

            <div class="delivery-item">
                <span>Province</span>
                <strong>{{ $order->state }}</strong>
            </div>

            @if ($order->postal_code)
                <div class="delivery-item">
                    <span>Postal Code</span>
                    <strong>{{ $order->postal_code }}</strong>
                </div>
            @endif

            @if ($order->landmark)
                <div class="delivery-item">
                    <span>Landmark / Location</span>
                    <strong>{{ $order->landmark }}</strong>
                </div>
            @endif

        </div>

    @else

        <p class="delivery-empty">
            No delivery details were recorded for this order. It was placed before delivery details were collected at checkout.
        </p>

    @endif

</section>
