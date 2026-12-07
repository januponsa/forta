<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Dokumen Sidang')</title>
    <style>
        @font-face {
            font-family: 'Titillium Web';
            font-style: normal;
            font-weight: 400;
            src: url("{{ public_path('fonts/TitilliumWeb-Regular.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Titillium Web';
            font-style: normal;
            font-weight: bold;
            src: url("{{ public_path('fonts/TitilliumWeb-Bold.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Titillium Web';
            font-style: italic;
            font-weight: 400;
            src: url("{{ public_path('fonts/TitilliumWeb-Italic.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Titillium Web';
            font-style: italic;
            font-weight: bold;
            src: url("{{ public_path('fonts/TitilliumWeb-BoldItalic.ttf') }}") format('truetype');
        }

        @font-face {
            font-family: 'Calibri';
            font-style: normal;
            font-weight: 400;
            src: url("{{ public_path('fonts/Carlito-Regular.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Calibri';
            font-style: normal;
            font-weight: bold;
            src: url("{{ public_path('fonts/Carlito-Bold.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Calibri';
            font-style: italic;
            font-weight: 400;
            src: url("{{ public_path('fonts/Carlito-Italic.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Calibri';
            font-style: italic;
            font-weight: bold;
            src: url("{{ public_path('fonts/Carlito-BoldItalic.ttf') }}") format('truetype');
        }

        @page {
            margin: 20mm 20mm 20mm 20mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            margin: 0;
            padding: 0;
            position: relative;
        }
        .header {
            width: 100%;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 2.5px solid #1f497d;
        }
        .header-subrule {
            border-bottom: 1px solid #1f497d;
            margin-top: -12px;
            margin-bottom: 14px;
        }
        .header table {
            width: 100%;
            border: none;
            border-collapse: collapse;
        }
        .header td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .header-logo {
            width: 115px;
            text-align: left;
            vertical-align: middle;
            padding-right: 12px;
        }
        .header-logo img {
            max-width: 110px;
            max-height: 62px;
            height: auto;
            width: auto;
        }
        .header-text {
            text-align: center;
            vertical-align: middle;
        }
        .header-univ {
            font-weight: bold;
            font-size: 14pt;
            color: #1f497d;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.2;
        }
        .header-faculty {
            font-weight: bold;
            font-size: 11pt;
            color: #111827;
            line-height: 1.25;
            margin-top: 2px;
        }
        .header-prodi {
            font-weight: bold;
            font-size: 10.5pt;
            color: #1f497d;
            line-height: 1.25;
        }
        .header-address {
            font-size: 8.5pt;
            color: #374151;
            line-height: 1.3;
            margin-top: 3px;
        }
        .document-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 10px 0 20px 0;
        }
        .document-subtitle {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0 0 20px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .table-data, .table-data th, .table-data td {
            border: 1px solid #000;
        }
        .table-data th {
            background-color: #b8cce4;
            padding: 5px 8px;
            font-weight: bold;
            text-align: center;
            font-size: 10pt;
        }
        .table-data td {
            padding: 5px 8px;
            font-size: 10pt;
        }
        .info-table td {
            border: none;
            padding: 2px 0;
            vertical-align: top;
            font-size: 11pt;
        }
        .info-label {
            width: 28%;
            font-weight: bold;
        }
        .info-colon {
            width: 3%;
        }
        .info-value {
            width: 69%;
        }
        .signature-block {
            margin-top: 30px;
            width: 100%;
        }
        .signature-left {
            width: 50%;
            float: left;
            text-align: left;
        }
        .signature-right {
            width: 50%;
            float: right;
            text-align: right;
        }
        .signature-center-right {
            margin-left: 50%;
            text-align: left;
            padding-left: 30px;
        }
        .signature-img {
            height: 60px;
            margin: 10px 0;
        }
        .clear {
            clear: both;
        }
        .page-break {
            page-break-after: always;
        }
        .watermark {
            position: fixed;
            top: 40%;
            left: 20%;
            font-size: 80pt;
            color: rgba(200, 200, 200, 0.5);
            transform: rotate(-45deg);
            z-index: -1;
            white-space: nowrap;
        }
        .keterangan {
            font-size: 9pt;
            font-style: italic;
            color: #1f497d;
        }
    </style>
</head>
<body>

    @php
        $lh = $letterheadData ?? null;
        $univName = $lh->university_name ?? ($template->university_name ?? 'UNIVERSITAS PRADITA');
        $facultyName = $lh->faculty ?? null;
        $prodiName = $lh->study_program ?? null;
        $campusAddress = $lh->campus_address ?? ($template->campus_address ?? null);
        $contactInfo = $lh->contact_info ?? ($template->contact_info ?? null);
        $sepWidth = $lh->separator_width ?? 2;
        $sepStyle = $lh->separator_style ?? 'solid';
        $sepColor = $lh->separator_color ?? '#1f497d';
    @endphp

    <div class="header" contenteditable="false" style="border-bottom: {{ $sepWidth }}px {{ $sepStyle }} {{ $sepColor }};">
        @if($lh && !empty($lh->header_html))
            {!! $lh->header_html !!}
        @else
            <table>
                <tr>
                    <td class="header-logo">
                        @if(isset($logoData) && $logoData)
                            <img src="{{ $logoData }}" alt="Logo Institusi">
                        @endif
                    </td>
                    <td class="header-text">
                        <div class="header-univ">{{ $univName }}</div>
                        @if($facultyName)
                            <div class="header-faculty">{{ $facultyName }}</div>
                        @endif
                        @if($prodiName)
                            <div class="header-prodi">{{ $prodiName }}</div>
                        @endif
                        @if($campusAddress || $contactInfo)
                            <div class="header-address">
                                @if($campusAddress){{ $campusAddress }}@endif
                                @if($campusAddress && $contactInfo)<br>@endif
                                @if($contactInfo){{ $contactInfo }}@endif
                            </div>
                        @endif
                    </td>
                    @if(isset($logoData) && $logoData)
                        <td style="width: 40px;"></td>
                    @endif
                </tr>
            </table>
        @endif
    </div>
    <div class="header-subrule" contenteditable="false" style="border-bottom-color: {{ $sepColor }};"></div>
    
    @yield('content')
    
</body>
</html>
