<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    /*
     * F-06 PDF (M06, PROJECT_SPEC.md Abschnitt 7): "A4-Vorlage mit
     * Logo-Platzhalter und zentralen Design-Tokens; finales Corporate
     * Design später austauschen" - bewusst schlicht gehalten (keine
     * echte Vereinsmarke verfügbar, siehe docs/DECISIONS.md).
     */
    @page {
        size: A4;
        margin: 70px 50px 90px 50px;
    }

    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 11px;
        color: #1f2937;
    }

    header {
        position: fixed;
        top: -50px;
        left: 0;
        right: 0;
        height: 40px;
        border-bottom: 2px solid #111827;
        padding-bottom: 6px;
    }

    header .logo-placeholder {
        display: inline-block;
        font-size: 10px;
        font-weight: bold;
        letter-spacing: 1px;
        color: #6b7280;
        border: 1px solid #9ca3af;
        padding: 4px 8px;
    }

    footer {
        position: fixed;
        bottom: -70px;
        left: 0;
        right: 0;
        height: 60px;
        border-top: 1px solid #d1d5db;
        padding-top: 6px;
        font-size: 9px;
        color: #6b7280;
    }

    footer .qr {
        float: right;
        width: 52px;
        height: 52px;
    }

    h1 {
        font-size: 20px;
        margin: 0 0 4px 0;
    }

    .draft-banner {
        background: #fef3c7;
        border: 1px solid #f59e0b;
        color: #92400e;
        font-weight: bold;
        padding: 6px 10px;
        margin-bottom: 12px;
    }

    table.meta {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0 16px 0;
    }

    table.meta td {
        border: 1px solid #d1d5db;
        padding: 5px 8px;
        vertical-align: top;
    }

    table.meta td.label {
        font-weight: bold;
        width: 25%;
        background: #f3f4f6;
    }

    h2 {
        font-size: 14px;
        margin: 16px 0 4px 0;
        border-bottom: 1px solid #d1d5db;
    }

    .richtext img {
        max-width: 100%;
    }

    .richtext table {
        border-collapse: collapse;
        width: 100%;
    }

    .richtext table td,
    .richtext table th {
        border: 1px solid #9ca3af;
        padding: 4px;
    }

    .short-description {
        margin: 0 0 10px 0;
        font-style: italic;
        color: #4b5563;
    }

    .tags {
        margin: 0 0 16px 0;
        font-size: 10px;
        color: #6b7280;
    }
</style>
</head>
<body>
<header>
    <span class="logo-placeholder">VDBS e. V.</span>
</header>

<footer>
    @if($qrDataUri)
        <img class="qr" src="{{ $qrDataUri }}" alt="QR-Code">
    @endif
    MethodenMatrix &ndash; {{ $title }}
</footer>

@if($isDraftPreview)
    <div class="draft-banner">ENTWURF &ndash; nicht veröffentlicht</div>
@endif

<h1>{{ $title }}</h1>

@if($shortDescription)
    <p class="short-description">{{ $shortDescription }}</p>
@endif

<table class="meta">
    <tr>
        <td class="label">Phase</td>
        <td>{{ $phase ?? '–' }}</td>
        <td class="label">Dauer</td>
        <td>{{ $durationLabel }}</td>
    </tr>
    <tr>
        <td class="label">Gruppengröße</td>
        <td>{{ $groupSizeLabel }}</td>
        <td class="label">Sozialform</td>
        <td>{{ $socialFormNames }}</td>
    </tr>
    <tr>
        <td class="label">Methodentyp</td>
        <td>{{ $methodType ?? '–' }}</td>
        <td class="label">Durchführungsort</td>
        <td>{{ $locationLabel }}</td>
    </tr>
</table>

@if($tagNames)
    <p class="tags">Schlagwörter: {{ $tagNames }}</p>
@endif

<h2>Material</h2>
@if($materialNotRequired)
    <p>Kein Material erforderlich.</p>
@else
    <div class="richtext">{!! $materialHtml !!}</div>
@endif

<h2>Durchführung</h2>
<div class="richtext">{!! $durchfuehrungHtml !!}</div>
</body>
</html>
