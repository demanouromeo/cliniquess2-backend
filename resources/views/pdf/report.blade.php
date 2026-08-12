<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1f2937; }
        .header { margin-bottom: 16px; border-bottom: 2px solid #17803f; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #17803f; font-size: 18px; }
        .header p { margin: 2px 0; font-size: 11px; color: #4b5563; }
        h2 { font-size: 14px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { padding: 6px 8px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
        th { background: #f9fafb; text-transform: uppercase; font-size: 10px; color: #6b7280; }
        .summary td { border: none; padding: 3px 8px; }
        .summary td:first-child { color: #6b7280; }
        .footer { margin-top: 24px; font-size: 10px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cliniques Sainte Sylvie</h1>
        <p>{{ $title }}</p>
        <p>P&eacute;riode : {{ $from }} &agrave; {{ $to }}</p>
    </div>

    <h2>R&eacute;sum&eacute;</h2>
    <table class="summary">
        @foreach($summary as $label => $value)
            <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    <h2>D&eacute;tail</h2>
    <table>
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Cliniques Sainte Sylvie &middot; cliniquess@gmail.com &middot; +237 675 527 145 &middot; g&eacute;n&eacute;r&eacute; le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
