<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 12px; }
        h1 { text-align: center; font-size: 22px; margin: 40px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        th { background: #f3f4f6; }
        .total { text-align: right; margin-top: 25px; font-size: 16px; font-weight: bold; }
    </style>
</head>
<body>
    <strong>{{ $school->name }}</strong>
    <h1>Reçu de paiement</h1>
    <p>Référence : {{ $payment->reference }}<br>Reçu n° : {{ $payment->receipt_number ?? $payment->reference }}<br>Date : {{ $payment->paid_at?->format('d/m/Y H:i') }}<br>Méthode : {{ $payment->method ?? '—' }}</p>
    <table>
        <thead><tr><th>Élève</th><th>Frais</th><th>Montant</th></tr></thead>
        <tbody>
            @foreach ($payment->allocations as $allocation)
                <tr>
                    <td>{{ trim(($allocation->enrollment?->student?->first_name ?? '').' '.($allocation->enrollment?->student?->last_name ?? '')) }}</td>
                    <td>{{ $allocation->fee?->name ?? 'Frais scolaire' }}</td>
                    <td>{{ number_format((float) $allocation->amount, 0, ',', ' ') }} {{ $payment->currency }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="total">Total reçu : {{ number_format((float) $payment->amount, 0, ',', ' ') }} {{ $payment->currency }}</p>
</body>
</html>
