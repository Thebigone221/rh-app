<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Liste des Employés</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #1a237e; padding-bottom: 8px; }
        .header h1 { color: #1a237e; margin: 0; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1a237e; color: white; padding: 6px 4px; text-align: left; font-size: 9px; }
        td { padding: 4px; border-bottom: 1px solid #ddd; }
        tr:nth-child(even) { background: #f9f9f9; }
        .footer { text-align: center; margin-top: 15px; color: #666; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SONATEL - Liste des Employés</h1>
        <p>Généré le {{ $date_generation }} | Total: {{ $employes->count() }} employés</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>Matricule</th>
                <th>Nom et Prénom</th>
                <th>Email</th>
                <th>Poste</th>
                <th>Département</th>
                <th>Statut</th>
                <th>Date Embauché</th>
            </tr>
        </thead>
        <tbody>
            @foreach($employes as $e)
            <tr>
                <td>{{ $e->matricule }}</td>
                <td>{{ $e->full_name }}</td>
                <td>{{ $e->email }}</td>
                <td>{{ $e->poste }}</td>
                <td>{{ $e->departement?->nom ?? '-' }}</td>
                <td>{{ $e->statut }}</td>
                <td>{{ $e->date_embauche?->format('d/m/Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="footer">
        <p>Document généré automatiquement - RH Sonatel</p>
    </div>
</body>
</html>
