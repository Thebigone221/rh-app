<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bulletin de Paie - {{ $bulletin->employe->full_name }} - {{ str_pad($bulletin->mois, 2, '0', STR_PAD_LEFT) }}/{{ $bulletin->annee }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #1a237e; padding-bottom: 8px; }
        .header h1 { color: #1a237e; margin: 0; font-size: 16px; }
        .header h2 { color: #555; margin: 4px 0 0; font-size: 12px; font-weight: normal; }
        .section { margin-bottom: 12px; }
        .section h3 { background: #1a237e; color: white; padding: 4px 8px; font-size: 11px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th { background: #e8eaf6; padding: 4px 6px; border: 1px solid #ccc; text-align: left; font-size: 9px; }
        td { padding: 3px 6px; border: 1px solid #ddd; }
        .label { font-weight: bold; width: 50%; background: #f5f5f5; }
        .total { font-weight: bold; background: #fff3e0; }
        .net { font-weight: bold; background: #1a237e; color: white; }
        .right { text-align: right; }
        .footer { margin-top: 20px; border-top: 1px solid #ccc; padding-top: 6px; font-size: 8px; color: #888; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SONATEL SA</h1>
        <h2>BULLETIN DE PAIE</h2>
        <p>Période : {{ str_pad($bulletin->mois, 2, '0', STR_PAD_LEFT) }}/{{ $bulletin->annee }} — Généré le {{ now()->format('d/m/Y') }}</p>
    </div>

    <div class="section">
        <h3>Employé</h3>
        <table>
            <tr><td class="label">Matricule</td><td>{{ $bulletin->employe->matricule }}</td></tr>
            <tr><td class="label">Nom et Prénom</td><td>{{ $bulletin->employe->full_name }}</td></tr>
            <tr><td class="label">Poste</td><td>{{ $bulletin->employe->poste }}</td></tr>
            <tr><td class="label">Département</td><td>{{ $bulletin->employe->departement?->nom ?? '-' }}</td></tr>
            <tr><td class="label">Type de Contrat</td><td>{{ $bulletin->employe->type_contrat }}</td></tr>
        </table>
    </div>

    <div class="section">
        <h3>Composition du Salaire</h3>
        <table>
            <thead>
                <tr><th>Libellé</th><th class="right">Montant (FCFA)</th></tr>
            </thead>
            <tbody>
                <tr><td>Salaire de Base</td><td class="right">{{ number_format($bulletin->salaire_base, 0, ',', ' ') }}</td></tr>
                @if($bulletin->primes)
                    @foreach($bulletin->primes as $prime)
                        @php $libelle = is_array($prime) ? ($prime['libelle'] ?? 'Prime') : $prime; $montant = is_array($prime) ? ($prime['montant'] ?? 0) : 0; @endphp
                        <tr><td>Prime : {{ $libelle }}</td><td class="right">{{ number_format($montant, 0, ',', ' ') }}</td></tr>
                    @endforeach
                @endif
                @php
                    $primesArr = $bulletin->primes ?? [];
                    $totalBrut = $bulletin->salaire_base + (is_array($primesArr) ? collect($primesArr)->sum(fn($p) => is_array($p) ? ($p['montant'] ?? 0) : 0) : 0);
                @endphp
                <tr class="total"><td>Salaire Brut Total</td><td class="right">{{ number_format($totalBrut, 0, ',', ' ') }}</td></tr>
                @if($bulletin->deductions)
                    <tr><td colspan="2" style="background:#f5f5f5; font-weight:bold;">Retenues</td></tr>
                    @foreach($bulletin->deductions as $deduction)
                        @php $libelle = is_array($deduction) ? ($deduction['libelle'] ?? 'Retenue') : $deduction; $montant = is_array($deduction) ? ($deduction['montant'] ?? 0) : 0; @endphp
                        <tr><td>{{ $libelle }}</td><td class="right">- {{ number_format($montant, 0, ',', ' ') }}</td></tr>
                    @endforeach
                @endif
                @php
                    $deductionsArr = $bulletin->deductions ?? [];
                    $totalDeductions = is_array($deductionsArr) ? collect($deductionsArr)->sum(fn($d) => is_array($d) ? ($d['montant'] ?? 0) : 0) : 0;
                @endphp
                @if($totalDeductions > 0)
                    <tr><td>Total Retenues</td><td class="right">- {{ number_format($totalDeductions, 0, ',', ' ') }}</td></tr>
                @endif
                <tr class="net"><td>NET À PAYER</td><td class="right">{{ number_format($bulletin->net_a_payer, 0, ',', ' ') }} FCFA</td></tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>Sonatel SA - Route des Almadies, BP 10000 Dakar - RC SN DKR 2015 B 12345 - NINEA 123456789</p>
        <p>Document généré automatiquement le {{ now()->format('d/m/Y à H:i') }} — Statut : {{ ucfirst($bulletin->statut) }}</p>
    </div>
</body>
</html>
