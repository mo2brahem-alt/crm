<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40"
      lang="ar"
      dir="rtl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="ProgId" content="Word.Document">
    <meta name="Generator" content="Laravel ERP">
    <meta name="Originator" content="Laravel ERP">
    <title>{{ $title ?? config('app.name') }}</title>
    <style>
        @page {
            margin: 1.7cm;
            size: A4;
        }

        body {
            margin: 0;
            padding: 0;
            direction: rtl;
            font-family: Tahoma, "Segoe UI", Arial, sans-serif;
            font-size: 11pt;
            color: #0f172a;
            background: #ffffff;
        }

        .document {
            width: 100%;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 18px;
        }

        .brand-panel {
            display: inline-block;
            width: 64%;
            vertical-align: top;
        }

        .document-meta {
            display: inline-block;
            width: 34%;
            text-align: left;
            vertical-align: top;
        }

        .brand-mark {
            display: inline-block;
            width: 84px;
            height: 84px;
            margin-left: 14px;
            vertical-align: top;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            padding: 6px;
        }

        .brand-logo {
            max-width: 100%;
            max-height: 100%;
        }

        .brand-copy {
            display: inline-block;
            width: calc(100% - 110px);
            vertical-align: top;
        }

        .title {
            margin: 0;
            font-size: 22pt;
            font-weight: bold;
        }

        .subtitle {
            margin: 6px 0 0;
            line-height: 1.8;
            color: #475569;
        }

        .company-name {
            display: block;
            margin-bottom: 4px;
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
        }

        .grid {
            width: 100%;
            margin-top: 16px;
        }

        .grid-2 .card {
            display: inline-block;
            width: 48.2%;
            vertical-align: top;
        }

        .grid-2 .card + .card {
            margin-right: 2%;
        }

        .card {
            margin-top: 16px;
            padding: 14px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            background: #f8fafc;
            page-break-inside: avoid;
        }

        .label {
            margin: 0;
            color: #475569;
            font-size: 10pt;
            font-weight: bold;
        }

        .value {
            margin: 8px 0 0;
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            text-align: right;
            vertical-align: top;
        }

        th {
            background: #e2e8f0;
            font-size: 10pt;
            font-weight: bold;
        }

        .footer {
            width: 100%;
            margin-top: 22px;
        }

        .signature {
            display: inline-block;
            width: 48.2%;
            min-height: 72px;
            padding: 14px 16px;
            border: 1px dashed #94a3b8;
            border-radius: 14px;
            vertical-align: top;
        }

        .signature + .signature {
            margin-right: 2%;
        }
    </style>
</head>
<body>
    <div class="document">
        @yield('content')
    </div>
</body>
</html>
