<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Fiche Employé - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #1a237e; padding-bottom: 10px; }
        .header h1 { color: #1a237e; margin: 0; font-size: 18px; }
        .section { margin-bottom: 15px; }
        .section h2 { background: #1a237e; color: white; padding: 5px 10px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 8px; border: 1px solid #ddd; }
        .label { font-weight: bold; width: 40%; background: #f5f5f5; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SONATEL - Fiche Employé</h1>
        <p>Généré le {{ now()->format('d/m/Y') }}</p>
    </div>
    <div class="section">
        <h2>Informations Générales</h2>
        <table>
            <tr><td class="label">Matricule</td><td>{{ $employe->matricule }}</td></tr>
            <tr><td class="label">Nom et Prénom</td><td>{{ $employe->full_name }}</td></tr>
            <tr><td class="label">Email</td><td>{{ $employe->email }}</td></tr>
            <tr><td class="label">Téléphone</td><td>{{ $employe->telephone ?? '-' }}</td></tr>
            <tr><td class="label">Date de Naissance</td><td>{{ $employe->date_naissance?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="label">Sexe</td><td>{{ $employe->sexe ?? '-' }}</td></tr>
            <tr><td class="label">Nationalité</td><td>{{ $employe->nationalite ?? '-' }}</td></tr>
        </table>
    </div>
    <div class="section">
        <h2>Informations Professionnelles</h2>
        <table>
            <tr><td class="label">Poste</td><td>{{ $employe->poste }}</td></tr>
            <tr><td class="label">Département</td><td>{{ $employe->departement?->nom ?? '-' }}</td></tr>
            <tr><td class="label">Date d'Embauche</td><td>{{ $employe->date_embauche?->format('d/m/Y') }}</td></tr>
            <tr><td class="label">Type de Contrat</td><td>{{ $employe->type_contrat }}</td></tr>
            <tr><td class="label">Salaire de Base</td><td>{{ number_format($employe->salaire_base, 0, ',', ' ') }} FCFA</td></tr>
            <tr><td class="label">Statut</td><td>{{ $employe->statut }}</td></tr>
        </table>
    </div>
    @if($employe->competences)
    <div class="section">
        <h2>Compétences</h2>
        <p>{{ is_array($employe->competences) ? implode(', ', $employe->competences) : $employe->competences }}</p>
    </div>
    @endif
</body>
</html>
