<div class="document-footer">
    <div class="footer-divider"></div>
    <table class="footer-table">
        <tr>
            <td class="footer-left">
                <p class="footer-text">Sonatel SA - RC Dakar SN DKR 2015 B 12345</p>
                <p class="footer-text">NINEA : 123456789 - Capital : 10 000 000 000 FCFA</p>
            </td>
            <td class="footer-right">
                <p class="footer-text">Document généré automatiquement le {{ $date }}</p>
                <p class="footer-text">{{ $type_label }} - {{ $employe->full_name }}</p>
            </td>
        </tr>
    </table>
</div>
<style>
    .document-footer { margin-top: 30px; }
    .footer-divider { height: 1px; background: #ccc; margin-bottom: 5px; }
    .footer-table { width: 100%; border-collapse: collapse; }
    .footer-left { width: 50%; vertical-align: top; }
    .footer-right { width: 50%; vertical-align: top; text-align: right; }
    .footer-text { margin: 1px 0; font-size: 8px; color: #888; }
</style>
