<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 13px; line-height: 1.7; }
        .header { text-align: center; margin-bottom: 60px; }
        h1 { font-size: 22px; text-transform: uppercase; margin: 50px 0; }
        .content { margin: 0 40px; text-align: justify; }
        .signature { margin-top: 90px; text-align: right; }
    </style>
</head>
<body>
    <div class="header"><strong>{{ $school->name }}</strong><br>{{ $school->address_line }}</div>
    <h1>{{ $title }}</h1>
    <div class="content">
        <p>Nous soussignés, représentant l’établissement <strong>{{ $school->name }}</strong>, attestons que l’élève
            <strong>{{ trim($student->first_name.' '.$student->last_name) }}</strong> {{ $statement }}</p>
        <p>Classe : {{ $enrollment->schoolClass?->name ?? 'Non renseignée' }}.</p>
        @isset($attendance_count)
            <p>Présences ou retards enregistrés : {{ $attendance_count }}. Absences : {{ $absence_count }}.</p>
        @endisset
        <p>La présente attestation est délivrée à l’intéressé(e) pour servir et valoir ce que de droit.</p>
    </div>
    <div class="signature">Fait le {{ now()->format('d/m/Y') }}<br><br>La Direction</div>
</body>
</html>
