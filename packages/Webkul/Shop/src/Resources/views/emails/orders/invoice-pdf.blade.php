<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $invoice->increment_id }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.5;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #000;
        }
        .header img {
            max-width: 150px;
            max-height: 50px;
            margin-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #000;
        }
        .company-info {
            margin-top: 10px;
            font-size: 11px;
        }
        .invoice-info {
            margin-bottom: 20px;
        }
        .invoice-info table {
            width: 100%;
        }
        .invoice-info td {
            padding: 5px 0;
        }
        .addresses {
            width: 100%;
            margin-bottom: 30px;
        }
        .addresses td {
            width: 50%;
            vertical-align: top;
            padding-right: 20px;
        }
        .address-block {
            margin-bottom: 20px;
        }
        .address-title {
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 5px;
            color: #000;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th {
            background-color: #f5f5f5;
            padding: 10px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #000;
        }
        .items-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #ddd;
        }
        .totals {
            width: 300px;
            margin-left: auto;
            margin-top: 20px;
        }
        .totals table {
            width: 100%;
        }
        .totals td {
            padding: 5px 0;
        }
        .totals .label {
            text-align: right;
            padding-right: 20px;
        }
        .totals .amount {
            text-align: right;
            font-weight: bold;
        }
        .grand-total {
            border-top: 2px solid #000;
            font-size: 14px;
            font-weight: bold;
        }
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>
<body>
    {{-- Header --}}
    <div class="header">
        @if ($logo = core()->getConfigData('sales.invoice_settings.pdf_print_outs.logo'))
            <img src="{{ Storage::url($logo) }}">
        @endif

        <h1>INVOICE</h1>
        <div class="company-info">
            <strong>{{ config('app.name') }}</strong><br>
            @if(core()->getConfigData('sales.shipping.origin.store_name'))
                {{ core()->getConfigData('sales.shipping.origin.store_name') }}<br>
            @endif
            @if(core()->getConfigData('sales.shipping.origin.address'))
                {{ core()->getConfigData('sales.shipping.origin.address') }}<br>
            @endif
            @if(core()->getConfigData('sales.shipping.origin.city'))
                {{ core()->getConfigData('sales.shipping.origin.city') }}, 
                {{ core()->getConfigData('sales.shipping.origin.state') }} 
                {{ core()->getConfigData('sales.shipping.origin.zipcode') }}<br>
            @endif
            @if(core()->getConfigData('sales.shipping.origin.contact'))
                Phone: {{ core()->getConfigData('sales.shipping.origin.contact') }}<br>
            @endif
            @if(core()->getConfigData('emails.configure.email_settings.shop_email_from'))
                Email: {{ core()->getConfigData('emails.configure.email_settings.shop_email_from') }}
            @endif
        </div>
    </div>

    {{-- Invoice Info --}}
    <div class="invoice-info">
        <table>
            <tr>
                <td>
                    @if (core()->getConfigData('sales.invoice_settings.pdf_print_outs.invoice_id'))
                        <strong>Invoice Number:</strong> #{{ $invoice->increment_id }}
                    @endif
                </td>
                <td style="text-align: right;"><strong>Invoice Date:</strong> {{ core()->formatDate($invoice->created_at, 'Y-m-d') }}</td>
            </tr>
            <tr>
                <td>
                    @if (core()->getConfigData('sales.invoice_settings.pdf_print_outs.order_id'))
                        <strong>Order Number:</strong> #{{ $invoice->order->increment_id }}
                    @endif
                </td>
                <td style="text-align: right;"><strong>Order Date:</strong> {{ core()->formatDate($invoice->order->created_at, 'Y-m-d') }}</td>
            </tr>
            <tr>
                <td><strong>Status:</strong> {{ $invoice->status_label }}</td>
                <td style="text-align: right;"><strong>Payment Method:</strong> {{ core()->getConfigData('sales.payment_methods.' . $invoice->order->payment->method . '.title') }}</td>
            </tr>
        </table>
    </div>

    {{-- Addresses --}}
    <table class="addresses">
        <tr>
            @if($invoice->order->billing_address)
            <td>
                <div class="address-block">
                    <div class="address-title">BILL TO:</div>
                    {{ $invoice->order->billing_address->company_name ?? '' }}<br>
                    {{ $invoice->order->billing_address->name }}<br>
                    {{ $invoice->order->billing_address->address }}<br>
                    {{ $invoice->order->billing_address->city }}, {{ $invoice->order->billing_address->state }} {{ $invoice->order->billing_address->postcode }}<br>
                    Phone: {{ $invoice->order->billing_address->phone }}<br>
                    Email: {{ $invoice->order->customer_email }}
                </div>
            </td>
            @endif

            @if($invoice->order->shipping_address)
            <td>
                <div class="address-block">
                    <div class="address-title">SHIP TO:</div>
                    {{ $invoice->order->shipping_address->company_name ?? '' }}<br>
                    {{ $invoice->order->shipping_address->name }}<br>
                    {{ $invoice->order->shipping_address->address }}<br>
                    {{ $invoice->order->shipping_address->city }}, {{ $invoice->order->shipping_address->state }} {{ $invoice->order->shipping_address->postcode }}<br>
                    Phone: {{ $invoice->order->shipping_address->phone }}
                    @if($invoice->order->shipping_title)
                        <br><br><strong>Shipping Method:</strong><br>{{ $invoice->order->shipping_title }}
                    @endif
                </div>
            </td>
            @endif
        </tr>
    </table>

    {{-- Items Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 15%;">SKU</th>
                <th style="width: 40%;">Product</th>
                <th style="width: 15%; text-align: right;">Price</th>
                <th style="width: 10%; text-align: center;">Qty</th>
                <th style="width: 20%; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->getTypeInstance()->getOrderedItem($item)->sku }}</td>
                <td>
                    <strong>{{ $item->name }}</strong>
                    @if(isset($item->additional['attributes']))
                        <br>
                        @foreach($item->additional['attributes'] as $attribute)
                            <small>{{ $attribute['attribute_name'] }}: {{ $attribute['option_label'] }}</small><br>
                        @endforeach
                    @endif
                </td>
                <td style="text-align: right;">{{ core()->formatBasePrice($item->base_price) }}</td>
                <td style="text-align: center;">{{ $item->qty }}</td>
                <td style="text-align: right;">{{ core()->formatBasePrice($item->base_total) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Totals --}}
    <div class="totals">
        <table>
            <tr>
                <td class="label">Subtotal:</td>
                <td class="amount">{{ core()->formatBasePrice($invoice->base_sub_total) }}</td>
            </tr>
            @if($invoice->order->shipping_address)
            <tr>
                <td class="label">Shipping & Handling:</td>
                <td class="amount">{{ core()->formatBasePrice($invoice->base_shipping_amount) }}</td>
            </tr>
            @endif
            <tr>
                <td class="label">Tax:</td>
                <td class="amount">{{ core()->formatBasePrice($invoice->base_tax_amount) }}</td>
            </tr>
            @if($invoice->base_discount_amount > 0)
            <tr>
                <td class="label">Discount:</td>
                <td class="amount">-{{ core()->formatBasePrice($invoice->base_discount_amount) }}</td>
            </tr>
            @endif
            <tr class="grand-total">
                <td class="label">GRAND TOTAL:</td>
                <td class="amount">{{ core()->formatBasePrice($invoice->base_grand_total) }}</td>
            </tr>
        </table>
    </div>

    {{-- Footer --}}
    <div class="footer">
        @if ($footerText = core()->getConfigData('sales.invoice_settings.pdf_print_outs.footer_text'))
            <p>{{ $footerText }}</p>
        @endif
        <p>Thank you for your business!</p>
        <p>This is a computer-generated invoice and does not require a signature.</p>
    </div>
</body>
</html>
