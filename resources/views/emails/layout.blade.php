<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'RH Sonatel')</title>
    <style>
        body { margin: 0; padding: 0; background: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .wrapper { max-width: 600px; margin: 0 auto; padding: 24px 16px; }
        .header { background: linear-gradient(135deg, #1a237e, #0f1460); color: white; padding: 24px 32px; border-radius: 12px 12px 0 0; }
        .header h1 { margin: 0; font-size: 20px; font-weight: 700; }
        .body { background: white; padding: 32px; border-radius: 0 0 12px 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .body p { color: #374151; line-height: 1.6; margin: 0 0 16px; }
        .btn { display: inline-block; padding: 10px 24px; background: #1a237e; color: white !important; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; }
        .footer { margin-top: 24px; text-align: center; color: #9ca3af; font-size: 12px; }
        .detail { background: #f9fafb; border-radius: 8px; padding: 16px; margin: 16px 0; }
        .detail-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 14px; }
        .detail-label { color: #6b7280; }
        .detail-value { font-weight: 600; color: #111827; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>RH Sonatel</h1>
        </div>
        <div class="body">
            @yield('content')
        </div>
        <div class="footer">
            <p>RH Sonatel — Application de gestion des ressources humaines</p>
            <p>Cet email est généré automatiquement, merci de ne pas y répondre.</p>
        </div>
    </div>
</body>
</html>
