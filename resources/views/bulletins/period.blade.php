<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin scolaire</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #202a35; }
        h1, h2 { margin: 4px 0; }
        .header, .meta, .results { width: 100%; border-collapse: collapse; }
        .header td, .meta td { padding: 4px; vertical-align: top; }
        .subjects { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .subjects th, .subjects td { border: 1px solid #8994a0; padding: 5px; }
        .subjects th { background: #edf1f5; }
        .center { text-align: center; }
        .right { text-align: right; }
        .summary { margin-top: 14px; padding: 8px; border: 1px solid #8994a0; }
        .muted { color: #66717d; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td><strong>{{ $snapshot['school']['name'] ?? '' }}</strong><br>
                {{ $snapshot['school']['address'] ?? '' }} {{ $snapshot['school']['city'] ?? '' }}<br>
                {{ $snapshot['school']['phone'] ?? '' }} · {{ $snapshot['school']['email'] ?? '' }}
            </td>
            <td class="right"><strong>ANNÉE SCOLAIRE</strong><br>{{ $snapshot['academic_year'] ?? '' }}</td>
        </tr>
    </table>
    <h1 class="center">BULLETIN DE NOTES</h1>
    <h2 class="center">{{ $snapshot['period']['name'] ?? '' }}</h2>
    <table class="meta">
        <tr>
            <td><strong>Élève :</strong> {{ $snapshot['student']['last_name'] ?? '' }} {{ $snapshot['student']['first_name'] ?? '' }}</td>
            <td><strong>Matricule :</strong> {{ $snapshot['student']['identifier'] ?? '—' }}</td>
            <td><strong>Classe :</strong> {{ $snapshot['class'] ?? '' }}</td>
        </tr>
    </table>
    <table class="subjects">
        <thead><tr><th>Matière</th><th>Coef.</th><th>Moyenne</th><th>Rang</th><th>Appréciation</th></tr></thead>
        <tbody>
        @foreach ($snapshot['subjects'] ?? [] as $subject)
            <tr>
                <td>{{ $subject['name'] ?? '' }}</td>
                <td class="center">{{ $subject['coefficient'] ?? '—' }}</td>
                <td class="center">{{ $subject['average'] ?? '—' }}</td>
                <td class="center">{{ $subject['rank'] ?? '—' }}</td>
                <td>{{ $subject['appreciation'] ?? '' }}</td>
            </tr>
            @foreach ($subject['evaluations'] ?? [] as $evaluation)
                <tr class="muted">
                    <td colspan="2">{{ $evaluation['name'] ?? $evaluation['type'] ?? 'Évaluation' }}</td>
                    <td class="center">{{ $evaluation['score'] ?? $evaluation['mark_status'] ?? '—' }} / {{ $evaluation['maximum_score'] ?? '—' }}</td>
                    <td colspan="2">{{ $evaluation['comment'] ?? '' }}</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>
    <div class="summary">
        <strong>Moyenne générale :</strong> {{ $snapshot['results']['general_average'] ?? '—' }} / {{ $snapshot['results']['reference_scale'] ?? 20 }}
        &nbsp;&nbsp; <strong>Rang :</strong> {{ $snapshot['results']['rank'] ?? '—' }}
        &nbsp;&nbsp; <strong>Absences :</strong> {{ $snapshot['attendance']['absences'] ?? 0 }}
        &nbsp;&nbsp; <strong>Retards :</strong> {{ $snapshot['attendance']['tardies'] ?? 0 }}
    </div>
    @if (!empty($snapshot['decision']))
        <p><strong>Décision :</strong> {{ $snapshot['decision']['decision'] ?? '' }} {{ $snapshot['decision']['comment'] ?? '' }}</p>
    @endif
    <p class="muted">Document généré le {{ $snapshot['generated_at'] ?? '' }}</p>
</body>
</html>
