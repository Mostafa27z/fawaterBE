<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $invoice->invoice_number ?? 'N/A' }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            color: #333;
            margin: 40px;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #111;
        }
        .info {
            margin-bottom: 25px;
            line-height: 1.5;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        td, th {
            padding: 8px;
            border: 1px solid #ddd;
        }
        th {
            background: #f9f9f9;
        }
        .right {
            text-align: right;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <h2>Invoice #{{ $invoice->invoice_number ?? 'INV-XXXXXX' }}</h2>

    <div class="info">
        <strong>Client:</strong> {{ $invoice->client_name ?? 'Unknown Client' }} <br>
        <strong>Email:</strong> {{ $invoice->client_email ?? 'N/A' }}
    </div>

    <table>
        <thead>
            <tr><th>Item</th><th>Qty</th><th>Price</th></tr>
        </thead>
        <tbody>
            @php $items = json_decode($invoice->items ?? '[]', true); @endphp
            @forelse($items as $item)
                <tr>
                    <td>{{ $item['name'] ?? 'Unnamed Item' }}</td>
                    <td>{{ $item['qty'] ?? 1 }}</td>
                    <td>{{ number_format($item['price'] ?? 0, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="right" style="color:#888;">No items</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="right"><strong>Total:</strong> {{ number_format($invoice->total ?? 0, 2) }}</p>

    <div class="footer">
        Thank you for your business!
    </div>
</body>
</html>
