<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $invoice->invoice_number ?? 'N/A' }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #444;
            background: #f9fafb;
        }

        .header {
            background: #3490dc;
            color: #fff;
            text-align: center;
            padding: 25px 0;
        }

        .header h1 {
            margin: 0;
            font-size: 32px;
            letter-spacing: 1px;
        }

        .header p {
            margin: 5px 0 0;
            font-size: 18px;
        }

        .content {
            background: #fff;
            margin: 30px auto;
            padding: 30px 40px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
            max-width: 800px;
        }

        .details {
            margin-bottom: 20px;
        }

        .details p {
            margin: 5px 0;
            font-size: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            padding: 12px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 15px;
        }

        th {
            background: #f3f4f6;
            text-align: left;
            font-weight: 600;
        }

        .total {
            margin-top: 30px;
            text-align: right;
        }

        .total p {
            margin: 5px 0;
            font-size: 16px;
        }

        .total strong {
            font-size: 18px;
            color: #000;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            font-size: 13px;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE</h1>
        <p>#{{ $invoice->invoice_number ?? 'INV-XXXXXX' }}</p>
    </div>

    <div class="content">
        <div class="details">
            <p><strong>Client:</strong> {{ $invoice->client_name ?? 'John Doe' }}</p>
            <p><strong>Date:</strong> {{ optional($invoice->created_at)->format('Y-m-d') ?? now()->format('Y-m-d') }}</p>
            <p><strong>Email:</strong> {{ $invoice->client_email ?? 'client@example.com' }}</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 50%">Item</th>
                    <th style="width: 25%">Qty</th>
                    <th style="width: 25%">Price</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $items = json_decode($invoice->items ?? '[]', true);
                @endphp

                @forelse($items as $item)
                    <tr>
                        <td>{{ $item['name'] ?? 'Unnamed Item' }}</td>
                        <td>{{ $item['qty'] ?? 1 }}</td>
                        <td>{{ number_format($item['price'] ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align:center; color:#888;">No items available</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="total">
            <p>Subtotal: {{ number_format($invoice->subtotal ?? 0, 2) }}</p>
            <p>Tax: {{ number_format($invoice->tax ?? 0, 2) }}</p>
            <p><strong>Total: {{ number_format($invoice->total ?? 0, 2) }}</strong></p>
        </div>
    </div>

    <div class="footer">
        <p>Thank you for your business!</p>
    </div>
</body>
</html>
