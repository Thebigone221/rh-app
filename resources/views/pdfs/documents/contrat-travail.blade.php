<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contrat de Travail - {{ $employe->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #333; }
        .content { padding: 0 10px; }
        .document-title { text-align: center; margin: 20px 0; }
        .document-title h2 { color: #1a237e; margin: 0; font-size: 16px; text-transform: uppercase; }
        .document-title p { color: #666; margin: 2px 0; font-size: 10px; }
        .preambule { margin-bottom: 15px; text-align: justify; font-style: italic; color: #555; }
        .article { margin-bottom: 12px; }
        .article h3 { color: #1a237e; font-size: 12px; margin: 0 0 4px 0; border-bottom: 1px solid #e0e0e0; padding-bottom: 2px; }
        .article p { margin: 3px 0; text-align: justify; }
        .signatures { margin-top: 30px; }
        .signatures table { width: 100%; border-collapse: collapse; }
        .signatures td { width: 50%; vertical-align: top; text-align: center; padding-top: 40px; }
        .signature-line { border-top: 1px solid #333; width: 80%; margin: 0 auto; padding-top: 5px; font-size: 10px; color: #555; }
        .info-block { background: #f5f5f5; padding: 8px 12px; margin: 10px 0; border-left: 3px solid #1a237e; }
    </style>
</head>
<body>
    @include('pdfs.documents._header')
    <div class="content">
        <div class="document-title">
            <h2>Contrat de Travail</h2>
            <p>Entre les soussignés</p>
        </div>

        <div class="preambule">
            <p>La Société <strong>SONATEL SA</strong>, société anonyme au capital de 10 000 000 000 FCFA, immatriculée au Registre du Commerce sous le numéro SN DKR 2015 B 12345, dont le siège social est situé Route des Almadies, BP 10000 Dakar, représentée par son Directeur des Ressources Humaines, dûment habilité aux fins des présentes,</p>
            <p>Ci-après désignée <strong>"l'Employeur"</strong>,</p>
            <p><strong>D'une part,</strong></p>
            <p>Et <strong>Mme/M. {{ $employe->full_name }}</strong>, né(e) le {{ $employe->date_naissance?->format('d/m/Y') ?? '[date]' }}{{ $employe->lieu_naissance ? ' à ' . $employe->lieu_naissance : '' }}, de nationalité {{ $employe->nationalite ?? 'sénégalaise' }}, demeurant {{ $employe->adresse ?? '[adresse]' }},</p>
            <p>Ci-après désigné(e) <strong>"le Salarié"</strong>,</p>
            <p><strong>D'autre part,</strong></p>
            <p>Il a été convenu et arrêté ce qui suit :</p>
        </div>

        @php
            $contrat_type = $employe->type_contrat ?? 'CDI';
            $duree_periode_essai = $contrat_type === 'CDI' ? '3 mois' : ($contrat_type === 'CDD' ? '1 mois' : '15 jours');
        @endphp

        <div class="article">
            <h3>Article 1 : Engagement</h3>
            <p>L'Employeur engage le Salarié à compter du <strong>{{ $employe->date_embauche?->format('d/m/Y') ?? '[date]' }}</strong> en qualité de <strong>{{ $employe->poste }}</strong>, au sein du département <strong>{{ $employe->departement?->nom ?? '[département]' }}</strong>.</p>
        </div>

        <div class="article">
            <h3>Article 2 : Type de Contrat</h3>
            <p>Le présent contrat est conclu pour une durée <strong>@switch($contrat_type)
                @case('CDI') indéterminée @break
                @case('CDD') déterminée @break
                @case('Stage') déterminée (stage) @break
                @default {{ $contrat_type }}
            @endswitch</strong>.</p>
        </div>

        <div class="article">
            <h3>Article 3 : Période d'Essai</h3>
            <p>Le Salarié sera soumis à une période d'essai d'une durée de <strong>{{ $duree_periode_essai }}</strong>, pendant laquelle chacune des parties pourra mettre fin au contrat sans préavis ni indemnité.</p>
        </div>

        <div class="article">
            <h3>Article 4 : Rémunération</h3>
            <p>En contrepartie de ses services, le Salarié percevra une rémunération mensuelle brute de <strong>{{ number_format($employe->salaire_base ?? 0, 0, ',', ' ') }} FCFA</strong>, payable à terme échu.</p>
        </div>

        <div class="article">
            <h3>Article 5 : Lieu de Travail</h3>
            <p>Le Salarié exercera ses fonctions au siège de la Société à Dakar, étant entendu que des déplacements professionnels pourront être effectués en fonction des nécessités du service.</p>
        </div>

        <div class="article">
            <h3>Article 6 : Durée du Travail</h3>
            <p>La durée du travail est fixée conformément à la législation en vigueur et aux dispositions conventionnelles applicables au sein de l'Entreprise.</p>
        </div>

        <div class="article">
            <h3>Article 7 : Obligations du Salarié</h3>
            <p>Le Salarié s'engage à :</p>
            <p>- Exécuter personnellement et consciencieusement les tâches confiées ;<br>
            - Respecter le règlement intérieur et les consignes de sécurité ;<br>
            - Observer une stricte confidentialité sur les informations dont il aura connaissance ;<br>
            - Consacrer toute son activité professionnelle à l'Employeur.</p>
        </div>

        <div class="article">
            <h3>Article 8 : Congés et Absences</h3>
            <p>Le Salarié bénéficiera des congés payés légaux et conventionnels, ainsi que des autorisations d'absence prévues par la réglementation en vigueur.</p>
        </div>

        <div class="article">
            <h3>Article 9 : Rupture du Contrat</h3>
            <p>Le présent contrat pourra être rompu par l'une ou l'autre des parties dans les conditions prévues par la législation du travail en vigueur et la convention collective applicable.</p>
        </div>

        <div class="info-block">
            <p><strong>Fait en deux exemplaires originaux, dont un remis à chaque partie.</strong></p>
        </div>

        <div class="signatures">
            <table>
                <tr>
                    <td>
                        <p class="signature-line">Le Salarié</p>
                        <p>{{ $employe->full_name }}</p>
                    </td>
                    <td>
                        <p class="signature-line">Pour l'Employeur</p>
                        <p>Le Directeur des Ressources Humaines</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    @include('pdfs.documents._footer')
</body>
</html>
