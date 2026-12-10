<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; margin: 24px; }
        .header { border-bottom: 3px solid #840000; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { font-size: 22px; font-weight: bold; color: #000; }
        .sub { color: #840000; font-size: 10px; letter-spacing: 2px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th { background: #000; color: #fff; padding: 7px; text-align: left; font-size: 11px; }
        td { border-bottom: 1px solid #ddd; padding: 7px; font-size: 11px; }
        .right { text-align: right; }
        .summary { width: 46%; margin-left: auto; margin-top: 16px; }
        .grand { font-weight: bold; font-size: 14px; background: #f5f5f5; }
    </style>
</head>
<body>
    <div class="header">
        @if (is_file(public_path('media/brand/zapitees-logo-light.png')))
            <img src="{{ public_path('media/brand/zapitees-logo-light.png') }}" alt="Zapitees" style="height:44px;width:auto;margin-bottom:6px;display:block;">
        @endif
        <div class="brand">ZAPITEES &mdash; {{ $legalName }}</div>
        <div class="sub">TELL YOUR STORY &bull; KOLKATA</div>
        <p style="margin:6px 0 0;font-size:11px;">
            {{ zp_setting('brand.address') }}<br>
            Email: {{ zp_setting('brand.email') }} | Phone: {{ zp_setting('brand.phone') }}<br>
            @if ($gstEnabled && $gstin)
                <strong>GSTIN:</strong> {{ $gstin }} | <strong>Origin State:</strong> {{ $originState }}
            @endif
        </p>
    </div>

    <table>
        <tr>
            <td style="border:none;width:55%;vertical-align:top;">
                <strong>Billed / Shipped To:</strong><br>
                {{ $order->customer_name }}<br>
                {{ $order->shipping_address['line1'] ?? '' }}<br>
                {{ $order->shipping_address['city'] ?? '' }}, {{ $order->shipping_address['state'] ?? '' }} - {{ $order->shipping_address['pincode'] ?? '' }}<br>
                Phone: {{ $order->customer_phone }}
            </td>
            <td style="border:none;width:45%;vertical-align:top;">
                <strong>{{ $gstEnabled ? 'TAX INVOICE' : 'ORDER RECEIPT' }}</strong><br>
                <strong>Invoice No:</strong> {{ $invoice->invoice_number }}<br>
                <strong>Order No:</strong> {{ $order->order_number }}<br>
                <strong>Date:</strong> {{ $invoice->issued_at->format('d M Y') }}<br>
                <strong>Payment:</strong> {{ strtoupper($order->payment_method) }} ({{ strtoupper($order->payment_status) }})
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>HSN</th>
                <th>Size / Color</th>
                <th class="right">Qty</th>
                <th class="right">GST %</th>
                <th class="right">Total (INR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->hsn_code }}</td>
                    <td>{{ $item->size }} / {{ $item->color }}</td>
                    <td class="right">{{ $item->qty }}</td>
                    <td class="right">{{ $item->gst_rate }}%</td>
                    <td class="right">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr><td>Taxable Value</td><td class="right">Rs. {{ number_format((float) $order->taxable_amount, 2) }}</td></tr>
        @if ($order->cgst_total > 0)
            <tr><td>CGST</td><td class="right">Rs. {{ number_format((float) $order->cgst_total, 2) }}</td></tr>
            <tr><td>SGST</td><td class="right">Rs. {{ number_format((float) $order->sgst_total, 2) }}</td></tr>
        @elseif ($order->igst_total > 0)
            <tr><td>IGST</td><td class="right">Rs. {{ number_format((float) $order->igst_total, 2) }}</td></tr>
        @endif
        @if ($order->discount_total > 0)
            <tr><td>Discount</td><td class="right">- Rs. {{ number_format((float) $order->discount_total, 2) }}</td></tr>
        @endif
        @if ($order->cod_fee > 0)
            <tr><td>COD Handling Fee</td><td class="right">Rs. {{ number_format((float) $order->cod_fee, 2) }}</td></tr>
        @endif
        <tr class="grand"><td>Grand Total</td><td class="right">Rs. {{ number_format((float) $order->grand_total, 2) }}</td></tr>
    </table>

    <p style="margin-top:26px;font-size:10px;color:#555;">
        Computer-generated {{ $gstEnabled ? 'GST Tax Invoice' : 'Receipt' }}. Subject to Kolkata Jurisdiction.
    </p>
</body>
</html>
