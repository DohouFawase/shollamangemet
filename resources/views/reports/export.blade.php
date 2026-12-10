<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <table>
        <thead><tr><th>Section</th><th>Indicateur</th><th>Valeur</th></tr></thead>
        <tbody>
            @foreach (array_slice($rows, 1) as $row)
                <tr><td>{{ $row[0] ?? '' }}</td><td>{{ $row[1] ?? '' }}</td><td>{{ $row[2] ?? '' }}</td></tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
