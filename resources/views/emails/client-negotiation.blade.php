@php
    $itemsSubtotal = (int) array_sum(array_column($items, 'subtotal'));
    $adjustment = $finalFee - $itemsSubtotal;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoiceNumber }} — {{ $projectTitle }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f5;font-family:'Segoe UI',Arial,sans-serif;color:#27272a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="width:100%;max-width:620px;background:#ffffff;border:1px solid #e4e4e7;border-radius:12px;overflow:hidden;">
                    {{-- Header --}}
                    <tr>
                        <td style="padding:22px 28px;border-bottom:1px solid #e4e4e7;background:#18181b;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <span style="display:inline-block;width:30px;height:30px;border-radius:8px;background:#ffffff;color:#18181b;font-size:15px;font-weight:700;line-height:30px;text-align:center;vertical-align:middle;">S</span>
                                        <span style="margin-left:8px;font-size:18px;font-weight:700;letter-spacing:0.4px;color:#ffffff;vertical-align:middle;">SONEX</span>
                                        <div style="margin-top:3px;font-size:10px;color:#a1a1aa;">Agentic AI Virtual Back-Office</div>
                                    </td>
                                    <td align="right" style="vertical-align:middle;">
                                        <div style="font-size:10px;font-weight:600;letter-spacing:1px;color:#a1a1aa;text-transform:uppercase;">Add-On Invoice</div>
                                        <div style="margin-top:4px;font-family:'Courier New',monospace;font-size:12px;color:#ffffff;">{{ $invoiceNumber }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 14px;font-size:13px;color:#52525b;">
                                Proyek: <strong style="color:#18181b;">{{ $projectTitle }}</strong>
                            </p>

                            <div style="font-size:13px;line-height:1.7;color:#3f3f46;">
                                {!! nl2br(e($bodyText)) !!}
                            </div>

                            {{-- Summary --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:22px;border:1px solid #e4e4e7;border-radius:8px;overflow:hidden;">
                                <tr>
                                    <td colspan="2" style="padding:10px 14px;background:#fafafa;border-bottom:1px solid #e4e4e7;font-size:10px;font-weight:700;letter-spacing:0.6px;color:#71717a;text-transform:uppercase;">
                                        Ringkasan Add-On
                                    </td>
                                </tr>
                                @forelse ($items as $item)
                                    <tr>
                                        <td style="padding:9px 14px;border-bottom:1px solid #f1f1f3;font-size:12px;color:#3f3f46;">
                                            {{ $item['title'] }}
                                            @if ($item['description'] !== '')
                                                <div style="margin-top:2px;font-size:10px;color:#a1a1aa;">{{ $item['description'] }}</div>
                                            @endif
                                        </td>
                                        <td align="right" style="padding:9px 14px;border-bottom:1px solid #f1f1f3;font-size:12px;font-weight:600;color:#18181b;white-space:nowrap;">
                                            {{ \App\Models\Project::formatRupiah((int) $item['subtotal']) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" style="padding:12px 14px;font-size:12px;color:#71717a;">Rincian add-on terlampir pada PDF invoice.</td>
                                    </tr>
                                @endforelse

                                @if ($adjustment !== 0)
                                    <tr>
                                        <td style="padding:9px 14px;border-bottom:1px solid #f1f1f3;font-size:12px;color:#52525b;">
                                            {{ $adjustment < 0 ? 'Penyesuaian negosiasi (diskon)' : 'Penyesuaian negosiasi' }}
                                        </td>
                                        <td align="right" style="padding:9px 14px;border-bottom:1px solid #f1f1f3;font-size:12px;color:#52525b;white-space:nowrap;">
                                            {{ $adjustment < 0 ? '−' : '+' }}{{ \App\Models\Project::formatRupiah(abs($adjustment)) }}
                                        </td>
                                    </tr>
                                @endif

                                <tr>
                                    <td style="padding:12px 14px;font-size:13px;font-weight:700;color:#18181b;">Total Add-On Final</td>
                                    <td align="right" style="padding:12px 14px;font-size:15px;font-weight:700;color:#18181b;white-space:nowrap;">
                                        {{ \App\Models\Project::formatRupiah($finalFee) }}
                                    </td>
                                </tr>
                            </table>

                            @if (filled($notes))
                                <div style="margin-top:18px;padding:11px 14px;border-left:3px solid #18181b;background:#fafafa;font-size:11px;line-height:1.6;color:#52525b;">
                                    <strong style="color:#18181b;">Catatan:</strong> {{ $notes }}
                                </div>
                            @endif

                            <div style="margin-top:18px;padding:12px 14px;border:1px solid #e4e4e7;border-radius:8px;background:#fafafa;font-size:11px;line-height:1.6;color:#52525b;">
                                PDF invoice resmi terlampir pada email ini. Jika setuju, cukup balas email untuk konfirmasi.
                                Pekerjaan tambahan akan dijadwalkan setelah konfirmasi diterima.
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:16px 28px;border-top:1px solid #e4e4e7;background:#fafafa;">
                            <p style="margin:0;font-size:11px;color:#71717a;">
                                <strong style="color:#3f3f46;">{{ $freelancerName }}</strong> · {{ $freelancerEmail }}
                            </p>
                            <p style="margin:6px 0 0;font-size:9px;line-height:1.5;color:#a1a1aa;">
                                Email ini dihasilkan melalui SONEX dengan persetujuan manusia (Human-in-the-Loop).
                                Analisis AI bersifat bantuan awal dan bukan nasihat hukum atau finansial resmi.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
