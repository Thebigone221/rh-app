<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lettre de Mutation - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #1565c0; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-body { margin: 15px 0; text-align: justify; }
        .document-body p { margin: 5px 0; }
        .info-block { background: #e3f2fd; border: 1px solid #bbdefb; border-left: 4px solid #1565c0; padding: 10px; margin: 15px 0; }
        .signature-block { margin-top: 40px; }
        .signature-line { margin-top: 40px; }
        .signature-line span { border-top: 1px solid #333; padding-top: 5px; display: inline-block; width: 250px; text-align: center; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Lettre de Mutation</h2>
        </div>

        <div class="document-body">
            <p><strong>Objet :</strong> Notification de mutation</p>
            <br>
            <p>Madame, Monsieur,</p>
            <br>
            <p>Nous vous informons par la présente de votre <strong>mutation</strong> au sein de notre société, décidée dans le cadre de l'organisation des services.</p>
        </div>

        <div class="info-block">
            <table>
                <tr><td><strong>Poste actuel :</strong></td><td>{{ $employe->poste }}</td></tr>
                <tr><td><strong>Nouveau poste :</strong></td><td>{{ $data['nouveau_poste'] ?? '[Nouveau poste]' }}</td></tr>
                <tr><td><strong>Département actuel :</strong></td><td>{{ $employe->departement?->nom ?? '[département]' }}</td></tr>
                <tr><td><strong>Nouveau département :</strong></td><td>{{ $data['nouveau_departement'] ?? '[Nouveau département]' }}</td></tr>
                <tr><td><strong>Nouveau lieu :</strong></td><td>{{ $data['nouveau_lieu'] ?? '[Nouveau lieu]' }}</td></tr>
                <tr><td><strong>Date d'effet :</strong></td><td>{{ $data['date_effet'] ?? now()->format('d/m/Y') }}</td></tr>
            </table>
        </div>

        <div class="document-body">
            <p><strong>Motif de la mutation :</strong></p>
            <p><em>{{ $data['motif'] ?? '[Motif de la mutation]' }}</em></p>
            <br>
            <p>Nous vous remercions pour votre contribution et restons à votre disposition pour tout accompagnement nécessaire dans le cadre de cette transition.</p>
            <br>
            <p>Nous vous prions d'agréer, Madame, Monsieur, l'expression de nos salutations distinguées.</p>
        </div>

        <div class="signature-block">
            <p>Dakar, le {{ $date }}</p>
            <div class="signature-line">
                <span>Le Directeur des Ressources Humaines</span>
            </div>
        </div>
    </div>
    @include('pdfs.documents._footer')
</body>
</html>
