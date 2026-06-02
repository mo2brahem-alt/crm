<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap');

        :root {
            color-scheme: light;
            --ink: #0f172a;
            --muted: #475569;
            --line: #cbd5e1;
            --soft: #f8fafc;
            --accent: #0f766e;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px;
            font-family: 'IBM Plex Sans Arabic', sans-serif;
            background: white;
            color: var(--ink);
        }

        .document {
            max-width: 960px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            padding-bottom: 24px;
            border-bottom: 2px solid var(--ink);
        }

        .brand-panel {
            display: flex;
            align-items: center;
            gap: 16px;
            max-width: 62%;
        }

        .brand-mark {
            width: 96px;
            height: 96px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            border: 1px solid var(--line);
            border-radius: 24px;
            background: white;
        }

        .brand-logo {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .brand-copy {
            min-width: 0;
        }

        .title {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }

        .subtitle {
            margin: 8px 0 0;
            color: var(--muted);
            line-height: 1.8;
        }

        .grid {
            display: grid;
            gap: 16px;
        }

        .grid-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .card {
            margin-top: 24px;
            padding: 18px 20px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: var(--soft);
        }

        .label {
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
        }

        .value {
            margin-top: 8px;
            font-size: 18px;
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
        }

        th,
        td {
            padding: 12px 14px;
            border: 1px solid var(--line);
            text-align: right;
            vertical-align: top;
        }

        th {
            background: #e2e8f0;
            font-size: 13px;
        }

        .footer {
            margin-top: 28px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .signature {
            min-height: 96px;
            padding: 18px 20px;
            border: 1px dashed var(--line);
            border-radius: 18px;
        }

        .text-muted {
            color: var(--muted);
        }

        .company-name {
            display: block;
            margin-bottom: 4px;
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
        }

        .document-meta {
            min-width: 220px;
            text-align: left;
        }

        @media print {
            body {
                padding: 0;
            }

            .document {
                max-width: none;
            }
        }

        @media (max-width: 720px) {
            body {
                padding: 20px;
            }

            .header {
                flex-direction: column;
            }

            .grid-2,
            .footer {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                max-width: none;
            }

            .document-meta {
                width: 100%;
                text-align: right;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="@yield('body_class')">
    <div class="document">
        @yield('content')
    </div>
    @stack('scripts')
</body>
</html>
