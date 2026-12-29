@php
    $hoursLabel = function (float $hours): string {
        if ($hours <= 0) {
            return '—';
        }

        return rtrim(rtrim(number_format($hours, 2, ',', '.'), '0'), ',');
    };

    $comparison = $payload->comparison;
    $verdict = $comparison['verdict'] ?? $comparison['classification'] ?? $comparison['status'] ?? null;
    $baseline = $comparison['agreed_scope'] ?? $comparison['baseline'] ?? $comparison['original_scope'] ?? null;
    $newRequest = $comparison['new_request'] ?? $comparison['request'] ?? $comparison['client_message'] ?? null;
    $reasoning = $comparison['reasoning'] ?? $comparison['summary'] ?? null;

    $brandLogoSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40">'
        . '<rect x="4.5" y="4.5" width="33" height="33" rx="9" fill="#1C1B1B"/>'
        . '<rect x="1.5" y="1.5" width="33" height="33" rx="9" fill="#FFD56C" stroke="#1C1B1B" stroke-width="2.4"/>'
        . '<path d="M18 9.45L25.6 13.25V18.95C25.6 23.7 22.28 26.08 18 26.55C13.72 26.08 10.4 23.7 10.4 18.95V13.25L18 9.45Z" fill="none" stroke="#1C1B1B" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M15.3 18.35L17.4 20.45L21.4 16.0" fill="none" stroke="#1C1B1B" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
    $brandLogoUri = 'data:image/svg+xml;base64,' . base64_encode($brandLogoSvg);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Invoice Add-On {{ $invoiceNumber }}</title>
    <style>
        @page {
            margin: 30px 34px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            line-height: 1.55;
            color: #27272a;
        }

        .preview-banner {
            margin-bottom: 18px;
            padding: 9px 12px;
            border: 1px solid #f59e0b;
            background: #fffbeb;
            color: #92400e;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .header-table,
        .meta-table,
        .items-table,
        .totals-table,
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: top;
        }

        .brand-lockup {
            border-collapse: collapse;
        }

        .brand-lockup td {
            vertical-align: middle;
            padding: 0;
        }

        .brand-logo {
            display: block;
            width: 36px;
            height: 36px;
        }

        .brand-lockup td.brand-name {
            padding-left: 10px;
            font-size: 19px;
            font-weight: bold;
            line-height: 1.1;
            letter-spacing: 0.4px;
            color: #18181b;
        }

        .brand-sub {
            margin-top: 5px;
            font-size: 9px;
            color: #71717a;
            letter-spacing: 0.2px;
        }

        .invoice-title {
            text-align: right;
        }

        .invoice-title h1 {
            margin: 0;
            font-size: 20px;
            line-height: 1.2;
            color: #18181b;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .invoice-title p {
            margin: 3px 0 0;
            font-size: 10px;
            color: #71717a;
        }

        .invoice-number {
            display: inline-block;
            margin-top: 7px;
            padding: 4px 9px;
            border: 1px solid #d4d4d8;
            border-radius: 4px;
            background: #fafafa;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 10px;
            color: #18181b;
        }

        .rule {
            margin: 17px 0;
            border-top: 1px solid #e4e4e7;
        }

        .meta-table td {
            width: 33.33%;
            vertical-align: top;
            padding-right: 14px;
        }

        .meta-label {
            margin-bottom: 4px;
            font-size: 8.5px;
            font-weight: bold;
            color: #a1a1aa;
            text-transform: uppercase;
            letter-spacing: 0.7px;
        }

        .meta-value {
            font-size: 10.5px;
            color: #27272a;
        }

        .meta-value strong {
            color: #18181b;
        }

        .meta-muted {
            font-size: 9.5px;
            color: #71717a;
        }

        .section-title {
            margin: 20px 0 8px;
            font-size: 10px;
            font-weight: bold;
            color: #18181b;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .context-box {
            padding: 10px 12px;
            border: 1px solid #e4e4e7;
            border-radius: 5px;
            background: #fafafa;
            font-size: 9.5px;
            color: #52525b;
        }

        .context-box p {
            margin: 0 0 5px;
        }

        .context-box p:last-child {
            margin-bottom: 0;
        }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            background: #fef3c7;
            color: #92400e;
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .items-table {
            margin-top: 9px;
            border: 1px solid #e4e4e7;
        }

        .items-table th {
            padding: 7px 8px;
            border-bottom: 1px solid #d4d4d8;
            background: #f4f4f5;
            color: #52525b;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .items-table td {
            padding: 8px;
            border-bottom: 1px solid #f1f1f3;
            vertical-align: top;
            font-size: 9.5px;
        }

        .items-table tr:last-child td {
            border-bottom: 0;
        }

        .items-table .right {
            text-align: right;
            white-space: nowrap;
        }

        .items-table .center {
            text-align: center;
            white-space: nowrap;
        }

        .item-title {
            font-weight: bold;
            color: #18181b;
        }

        .item-desc {
            margin-top: 2px;
            font-size: 8.8px;
            color: #71717a;
        }

        .totals-table {
            margin-top: 9px;
        }

        .totals-table td {
            padding: 4px 8px;
        }

        .totals-table .label {
            width: 72%;
            text-align: right;
            color: #52525b;
        }

        .totals-table .value {
            width: 28%;
            border-left: 1px solid #e4e4e7;
            text-align: right;
            font-weight: bold;
            color: #18181b;
            white-space: nowrap;
        }

        .totals-table .grand td {
            padding-top: 8px;
            padding-bottom: 8px;
            border-top: 2px solid #18181b;
            font-size: 12px;
            color: #18181b;
        }

        .totals-table .grand .label {
            font-weight: bold;
            color: #18181b;
        }

        .notes-box {
            margin-top: 16px;
            padding: 10px 12px;
            border-left: 3px solid #18181b;
            background: #fafafa;
            font-size: 9.5px;
            color: #52525b;
        }

        .notes-box strong {
            color: #18181b;
        }

        .signature-table {
            margin-top: 30px;
        }

        .signature-table td {
            width: 50%;
            vertical-align: top;
        }

        .signature-line {
            margin-top: 34px;
            border-top: 1px solid #a1a1aa;
            padding-top: 5px;
            font-size: 9px;
            color: #52525b;
        }

        .footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #e4e4e7;
            font-size: 8px;
            line-height: 1.5;
            color: #a1a1aa;
        }
    </style>
</head>
<body>
    @if ($isPreview)
        <div class="preview-banner">Preview — Dokumen belum dikirim ke klien</div>
    @endif

    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <table class="brand-lockup">
                    <tr>
                        <td>
                            <img class="brand-logo" src="{{ $brandLogoUri }}" width="36" height="36" alt="SONEX">
                        </td>
                        <td class="brand-name">SONEX</td>
                    </tr>
                </table>
                <div class="brand-sub">Agentic AI Virtual Back-Office · Human-in-the-Loop</div>
                <div class="brand-sub" style="margin-top: 6px;">
                    Penerbit: <strong>{{ $freelancer->name }}</strong><br>
                    {{ $freelancer->profession ?: 'Freelancer Profesional' }} · {{ $freelancer->email }}
                </div>
            </td>
            <td class="invoice-title" style="width: 42%;">
                <h1>Add-On Invoice</h1>
                <p>Addendum lingkup proyek</p>
                <div class="invoice-number">{{ $invoiceNumber }}</div>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table class="meta-table">
        <tr>
            <td>
                <div class="meta-label">Ditagihkan Kepada</div>
                <div class="meta-value"><strong>{{ $project->client_name }}</strong></div>
                <div class="meta-muted">{{ $project->client_email }}</div>
            </td>
            <td>
                <div class="meta-label">Proyek</div>
                <div class="meta-value"><strong>{{ $project->title }}</strong></div>
                <div class="meta-muted">
                    Nilai kontrak awal: {{ \App\Models\Project::formatRupiah((int) $project->base_budget) }}
                </div>
            </td>
            <td>
                <div class="meta-label">Tanggal Invoice</div>
                <div class="meta-value">{{ $invoiceDate }}</div>
                <div class="meta-muted">Jatuh tempo: {{ $dueDate }}</div>
            </td>
        </tr>
    </table>

    @if (filled($action->trigger_message) || $verdict || $reasoning)
        <div class="section-title">Dasar Penyesuaian Lingkup</div>
        <div class="context-box">
            @if (filled($action->trigger_message))
                <p><strong>Permintaan baru dari klien:</strong><br>{{ $action->trigger_message }}</p>
            @endif

            @if (is_array($baseline) && $baseline !== [])
                <p><strong>Kesepakatan awal:</strong><br>
                    @foreach ($baseline as $line)
                        · {{ is_scalar($line) ? $line : json_encode($line, JSON_UNESCAPED_UNICODE) }}<br>
                    @endforeach
                </p>
            @elseif (is_string($baseline) && $baseline !== '')
                <p><strong>Kesepakatan awal:</strong><br>{{ $baseline }}</p>
            @endif

            @if (is_string($newRequest) && $newRequest !== '')
                <p><strong>Ringkasan permintaan:</strong><br>{{ $newRequest }}</p>
            @endif

            @if (is_string($verdict) && $verdict !== '')
                <p><span class="badge">{{ $verdict }}</span></p>
            @endif

            @if (is_string($reasoning) && $reasoning !== '')
                <p><strong>Analisis agen:</strong><br>{{ $reasoning }}</p>
            @endif
        </div>
    @endif

    <div class="section-title">Rincian Pekerjaan Tambahan (Fixed-Price Addendum)</div>
    @php
        $isHybridInvoice = $payload->pricingModel === 'hybrid_task_based';
    @endphp
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: {{ $isHybridInvoice ? '55%' : '43%' }};">Deskripsi Pekerjaan</th>
                <th style="width: 9%;" class="center">Qty</th>
                @if ($isHybridInvoice)
                    <th style="width: 15%;" class="right">Skema</th>
                @else
                    <th style="width: 12%;" class="right">Estimasi Jam</th>
                    <th style="width: 15%;" class="right">Tarif / Jam</th>
                @endif
                <th style="width: 16%;" class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>
                        <div class="item-title">{{ $item['title'] }}</div>
                        @if ($item['description'] !== '')
                            <div class="item-desc">{{ $item['description'] }}</div>
                        @endif
                        @if ($isHybridInvoice && is_array($payload->pricingBreakdown))
                            <div class="item-desc">
                                {{ $payload->pricingBreakdown['category_label'] ?? 'Add-On Scope' }}
                                · Scope {{ $payload->pricingBreakdown['scope_label'] ?? 'Standar' }}
                                · Kompleksitas {{ strtoupper((string) ($payload->pricingBreakdown['complexity'] ?? 'medium')) }}
                            </div>
                        @elseif (($item['complexity_multiplier'] ?? 0) > 0)
                            <div class="item-desc">Kompleksitas ×{{ rtrim(rtrim(number_format((float) $item['complexity_multiplier'], 2, ',', '.'), '0'), ',') }}</div>
                        @endif
                    </td>
                    <td class="center">{{ rtrim(rtrim(number_format((float) $item['quantity'], 2, ',', '.'), '0'), ',') }}</td>
                    @if ($isHybridInvoice)
                        <td class="right">Fixed-Price</td>
                    @else
                        <td class="right">{{ $hoursLabel((float) $item['estimated_hours']) }}</td>
                        <td class="right">
                            {{ $item['hourly_rate'] > 0 ? \App\Models\Project::formatRupiah((int) $item['hourly_rate']) : '—' }}
                        </td>
                    @endif
                    <td class="right">{{ \App\Models\Project::formatRupiah((int) $item['subtotal']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isHybridInvoice ? 5 : 6 }}" class="center">Belum ada rincian item add-on.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td class="label">Subtotal penawaran awal</td>
            <td class="value">{{ \App\Models\Project::formatRupiah($itemsSubtotal) }}</td>
        </tr>

        @if ($adjustment !== 0)
            <tr>
                <td class="label">
                    {{ $adjustment < 0 ? 'Penyesuaian negosiasi (diskon)' : 'Penyesuaian negosiasi (tambahan)' }}
                </td>
                <td class="value">
                    {{ $adjustment < 0 ? '−' : '+' }}{{ \App\Models\Project::formatRupiah(abs($adjustment)) }}
                </td>
            </tr>
        @endif

        <tr class="grand">
            <td class="label">Total Add-On Final</td>
            <td class="value">{{ \App\Models\Project::formatRupiah($finalFee) }}</td>
        </tr>
    </table>

    <div class="notes-box">
        <strong>Catatan & ketentuan:</strong><br>
        @if (filled($notes))
            {{ $notes }}<br>
        @else
            Invoice ini merupakan addendum dari kesepakatan awal proyek. Pekerjaan tambahan dimulai setelah invoice dikonfirmasi dan pembayaran disepakati.<br>
        @endif
        Pembayaran paling lambat {{ $dueDate }}. Dokumen ini sah sebagai rincian biaya tambahan dan bukan pengganti kontrak utama.
    </div>

    <table class="signature-table">
        <tr>
            <td>
                <div class="meta-muted">Diterbitkan oleh,</div>
                <div class="signature-line">
                    <strong>{{ $freelancer->name }}</strong><br>
                    {{ $freelancer->profession ?: 'Freelancer' }}
                </div>
            </td>
            <td>
                <div class="meta-muted">Disetujui oleh,</div>
                <div class="signature-line">
                    <strong>{{ $project->client_name }}</strong><br>
                    Klien
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan otomatis oleh SONEX setelah persetujuan manusia (Human-in-the-Loop).
        Analisis AI bersifat bantuan awal dan bukan nasihat hukum atau finansial resmi.
        Invoice: {{ $invoiceNumber }} · Proyek: {{ $project->title }}
    </div>
</body>
</html>
