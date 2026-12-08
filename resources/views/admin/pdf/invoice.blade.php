<!DOCTYPE html>
<html>
<head>
    <style>
        * { margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2B211D;
            font-size: 11px;
            line-height: 1.4;
        }
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            border-bottom: 3px solid #B86F52;
            padding-bottom: 15px;
        }
        .logo h1 {
            font-size: 28px;
            color: #B86F52;
            margin: 0;
        }
        .logo small {
            color: #D8C3A5;
            font-size: 10px;
        }
        .invoice-meta {
            text-align: right;
        }
        .invoice-meta p {
            margin: 2px 0;
        }
        .invoice-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #B86F52;
            text-transform: uppercase;
            margin-bottom: 8px;
            border-bottom: 1px solid #E0D4C4;
            padding-bottom: 4px;
        }
        .section-content {
            font-size: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        thead {
            background: #F7F3EE;
            border-top: 1px solid #D8C3A5;
            border-bottom: 2px solid #B86F52;
        }
        th {
            padding: 8px;
            text-align: left;
            font-weight: bold;
            font-size: 10px;
            color: #2B211D;
        }
        td {
            padding: 8px;
            border-bottom: 1px solid #E0D4C4;
        }
        .amount {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .totals {
            margin-top: 15px;
            text-align: right;
        }
        .totals p {
            margin: 5px 0;
            font-size: 10px;
        }
        .totals .total-row {
            font-weight: bold;
            font-size: 12px;
            border-top: 2px solid #B86F52;
            padding-top: 5px;
            margin-top: 5px;
            color: #B86F52;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #D8C3A5;
            font-size: 9px;
            color: #888;
            text-align: center;
        }
        .row {
            display: flex;
            gap: 30px;
            margin-bottom: 10px;
        }
        .col {
            flex: 1;
        }
        .label {
            color: #888;
            font-size: 9px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .value {
            font-weight: 500;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="header">
            <div class="logo">
                <h1>AY<span style="color: #D8C3A5;">ZORA</span></h1>
                <small>E-Commerce</small>
            </div>
            <div class="invoice-meta">
                <p class="invoice-title">INVOICE</p>
                <p><strong>Order #{{ $order->id }}</strong></p>
                <p>{{ $order->created_at->format('M d, Y') }}</p>
                <p>Status: <strong>{{ ucfirst($order->status) }}</strong></p>
            </div>
        </div>

        <!-- Bill To / Ship To -->
        <div class="row">
            <div class="col">
                <div class="section-title">Bill To</div>
                <div class="section-content">
                    <p><strong>{{ $order->contact_name }}</strong></p>
                    <p>{{ $order->contact_email }}</p>
                    @if ($order->address)
                        <p>{{ $order->address }}</p>
                    @endif
                </div>
            </div>
            <div class="col">
                <div class="section-title">Ship To</div>
                <div class="section-content">
                    <p><strong>{{ $order->contact_name }}</strong></p>
                    @if ($order->address)
                        <p>{{ $order->address }}</p>
                    @else
                        <p><em>No shipping address provided</em></p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="section">
            <div class="section-title">Items</div>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th style="text-align: center;">Qty</th>
                        <th class="amount">Unit Price</th>
                        <th class="amount">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($order->orderItems as $item)
                        <tr>
                            <td>{{ $item->product?->name ?? 'Product no longer available' }}</td>
                            <td>{{ $item->product?->sku ?? '—' }}</td>
                            <td style="text-align: center;">{{ $item->quantity }}</td>
                            <td class="amount">${{ number_format($item->price, 2) }}</td>
                            <td class="amount">${{ number_format($item->quantity * $item->price, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: #888;">
                                No items recorded for this order.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Totals -->
        <div class="totals">
            <p><strong>Subtotal:</strong> <span class="amount">${{ number_format($order->total_amount, 2) }}</span></p>
            <p class="total-row"><strong>Total:</strong> <span class="amount" style="color: #B86F52;">${{ number_format($order->total_amount, 2) }}</span></p>
            <p><strong>Payment Method:</strong> {{ $order->payment_method_label }}</p>
        </div>

        <div class="footer">
            <p>Thank you for your order. This invoice is valid for accounting purposes.</p>
            <p>AYZORA E-Commerce | {{ now()->format('Y') }}</p>
        </div>
    </div>
</body>
</html>
