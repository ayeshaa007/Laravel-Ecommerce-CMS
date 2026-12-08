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
        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
            border-bottom: 3px solid #B86F52;
            padding-bottom: 12px;
        }
        .logo h1 {
            font-size: 24px;
            color: #B86F52;
            margin: 0;
        }
        .slip-meta {
            text-align: right;
        }
        .slip-title {
            font-size: 14px;
            font-weight: bold;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #B86F52;
            text-transform: uppercase;
            margin-bottom: 6px;
            border-bottom: 1px solid #E0D4C4;
            padding-bottom: 3px;
        }
        .row {
            display: flex;
            gap: 25px;
            margin-bottom: 20px;
        }
        .col { flex: 1; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead {
            background: #F7F3EE;
            border-top: 1px solid #D8C3A5;
            border-bottom: 2px solid #B86F52;
        }
        th {
            padding: 7px 8px;
            text-align: left;
            font-size: 10px;
        }
        td {
            padding: 7px 8px;
            border-bottom: 1px solid #E0D4C4;
        }
        .check-box {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1px solid #888;
            vertical-align: middle;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #D8C3A5;
            font-size: 9px;
            color: #888;
            text-align: center;
        }
        .courier-block {
            margin-top: 20px;
            padding: 10px;
            border: 1px solid #D8C3A5;
            border-radius: 4px;
        }
        .courier-label {
            font-size: 9px;
            color: #888;
            margin-bottom: 4px;
        }
        .courier-value {
            font-weight: bold;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="slip-container">
        <div class="header">
            <div class="logo">
                <h1>AY<span style="color: #D8C3A5;">ZORA</span></h1>
                <small style="font-size: 9px; color: #888;">Packing Slip</small>
            </div>
            <div class="slip-meta">
                <p class="slip-title">PACKING SLIP</p>
                <p><strong>Order #{{ $order->id }}</strong></p>
                <p>{{ $order->created_at->format('M d, Y') }}</p>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <div class="section-title">Ship To</div>
                <p><strong>{{ $order->contact_name }}</strong></p>
                @if ($order->address)
                    <p>{{ $order->address }}</p>
                @else
                    <p><em>No shipping address</em></p>
                @endif
            </div>
            @if ($order->courier_name || $order->tracking_number)
            <div class="col">
                <div class="section-title">Shipping Info</div>
                @if ($order->courier_name)
                    <p><strong>Courier:</strong> {{ $order->courier_name }}</p>
                @endif
                @if ($order->tracking_number)
                    <p><strong>Tracking:</strong> {{ $order->tracking_number }}</p>
                @endif
            </div>
            @endif
        </div>

        <!-- Items -->
        <div class="section-title">Items to Pack</div>
        <table>
            <thead>
                <tr>
                    <th style="width:20px;">&check;</th>
                    <th>Product</th>
                    <th>SKU</th>
                    <th style="text-align:center;">Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($order->orderItems as $item)
                    <tr>
                        <td><span class="check-box">&nbsp;</span></td>
                        <td>{{ $item->product?->name ?? 'Product no longer available' }}</td>
                        <td>{{ $item->product?->sku ?? '—' }}</td>
                        <td style="text-align:center;"><strong>{{ $item->quantity }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center; color: #888;">
                            No items recorded for this order.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top: 15px; font-size: 10px;">
            <strong>Total Items:</strong> {{ $order->orderItems->count() }} &nbsp;|&nbsp;
            <strong>Total Units:</strong> {{ $order->orderItems->sum('quantity') }}
        </div>

        <div class="footer">
            <p>AYZORA E-Commerce &bull; Packing slip for Order #{{ $order->id }}</p>
        </div>
    </div>
</body>
</html>
