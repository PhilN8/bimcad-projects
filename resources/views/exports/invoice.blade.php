<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $invoice->project->name }}</title>
    <style>
        body {
            font-family: sans-serif;
            padding: 40px;
        }

        h1 {
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .total {
            font-weight: bold;
            font-size: 1.2em;
            text-align: right;
            margin-top: 20px;
        }

        .header {
            margin-bottom: 40px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>INVOICE</h1>
        <p><strong>Project:</strong> {{ $invoice->project->name }}</p>
        <p><strong>Client:</strong> {{ $invoice->project->client->name }} ({{ $invoice->project->client->company }})</p>
        <p><strong>Date:</strong> {{ $invoice->created_at->format('Y-m-d') }}</p>
        <p><strong>Version:</strong> {{ $invoice->version }}</p>
    </div>

    <table>
        <tr>
            <th>Description</th>
            <th>Hours</th>
            <th>Rate</th>
            <th>Amount</th>
        </tr>
        @foreach ($invoice->lines as $line)
            <tr>
                <td>{{ $line['description'] }}</td>
                <td>{{ $line['hours'] ?? '—' }}</td>
                <td>{{ isset($line['rate']) && $line['rate'] !== null ? \App\Models\Invoice::formatAmount($line['rate']) : '—' }}</td>
                <td>{{ \App\Models\Invoice::formatAmount($line['amount']) }}</td>
            </tr>
        @endforeach
    </table>
    <div class="total">
        Total Due: ${{ number_format((float) $invoice->total, 2) }}
    </div>
</body>

</html>
