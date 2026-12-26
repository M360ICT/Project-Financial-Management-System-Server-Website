<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>PFMS Financial Summary Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #202b3c; margin: 20px; }
        .header { border-bottom: 2px solid #24588b; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #24588b; margin: 0; }
        .meta { font-size: 10px; color: #526176; margin-top: 4px; }
        h2 { font-size: 13px; color: #202b3c; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th { background-color: #f0f3f7; color: #526176; text-align: left; padding: 6px 8px; border: 1px solid #dce2e9; font-size: 10px; }
        td { padding: 6px 8px; border: 1px solid #dce2e9; font-size: 10px; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">M/S. MOHIUDDIN AHMED &amp; CO. — Project Financial Management System</p>
        <p class="meta">Financial Summary Report &middot; Generated: {{ $generatedAt }} &middot; By: {{ $generatedBy }}</p>
    </div>

    <h2>Project-wise Financial Summary</h2>
    <table>
        <thead>
            <tr>
                <th>Code &amp; Project</th>
                <th>Status</th>
                <th class="num">Budget</th>
                <th class="num">Disbursed</th>
                <th class="num">Expensed</th>
                <th class="num">Returned</th>
                <th class="num">Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($projects as $proj)
                <tr>
                    <td><strong>{{ $proj['code'] }}</strong> — {{ $proj['name'] }}</td>
                    <td>{{ $proj['status_label'] }}</td>
                    <td class="num">{{ $proj['currency'] }} {{ number_format((float) $proj['metrics']['total_budget'], 2) }}</td>
                    <td class="num">{{ $proj['currency'] }} {{ number_format((float) $proj['metrics']['total_disbursed'], 2) }}</td>
                    <td class="num">{{ $proj['currency'] }} {{ number_format((float) $proj['metrics']['total_expensed'], 2) }}</td>
                    <td class="num">{{ $proj['currency'] }} {{ number_format((float) $proj['metrics']['total_returned'], 2) }}</td>
                    <td class="num"><strong>{{ $proj['currency'] }} {{ number_format((float) $proj['metrics']['remaining_balance'], 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Recent Disbursements</h2>
    <table>
        <thead>
            <tr>
                <th>Disbursement #</th>
                <th>Project</th>
                <th>Method</th>
                <th>Recipient</th>
                <th>Date</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($disbursements as $d)
                <tr>
                    <td>{{ $d['disbursement_number'] }}</td>
                    <td>{{ $d['project_code'] }}</td>
                    <td>{{ $d['payment_method_label'] }}</td>
                    <td>{{ $d['recipient_name'] ?? '—' }}</td>
                    <td>{{ $d['disbursed_at'] ?? '—' }}</td>
                    <td class="num">{{ $d['currency'] }} {{ number_format((float) $d['amount'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #657184;">No disbursements recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
