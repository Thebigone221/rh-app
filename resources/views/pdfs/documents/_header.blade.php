<div class="document-header">
    <table class="header-table">
        <tr>
            <td class="header-logo">
                {{-- <img src="{{ public_path('images/logo-sonatel.png') }}" alt="Sonatel" width="120"> --}}
                <div class="logo-placeholder">SONATEL</div>
            </td>
            <td class="header-info">
                <h1 class="company-name">SONATEL SA</h1>
                <p class="company-address">Route des Almadies, BP 10000</p>
                <p class="company-address">Dakar, Sénégal</p>
                <p class="company-contact">Tél : +221 33 839 70 00</p>
                <p class="company-contact">Email : rh@sonatel.sn</p>
            </td>
            <td class="header-ref">
                <p class="ref-line"><strong>Réf :</strong> {{ $type_label }}/{{ $employe->matricule }}/{{ now()->format('Y') }}</p>
                <p class="ref-line"><strong>Dakar, le {{ $date }}</strong></p>
            </td>
        </tr>
    </table>
    <div class="header-divider"></div>
</div>
<style>
    .document-header { margin-bottom: 20px; }
    .header-table { width: 100%; border-collapse: collapse; }
    .header-logo { width: 120px; vertical-align: top; }
    .logo-placeholder { font-size: 20px; font-weight: bold; color: #1a237e; letter-spacing: 2px; }
    .header-info { vertical-align: top; }
    .company-name { margin: 0; color: #1a237e; font-size: 16px; }
    .company-address { margin: 2px 0; font-size: 10px; color: #555; }
    .company-contact { margin: 2px 0; font-size: 10px; color: #555; }
    .header-ref { width: 200px; vertical-align: top; text-align: right; }
    .ref-line { margin: 2px 0; font-size: 10px; color: #555; }
    .header-divider { height: 3px; background: #1a237e; margin-top: 10px; }
</style>
