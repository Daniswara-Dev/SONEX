<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kode Verifikasi Portal Proyek SONEX</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border:1px solid #e4e4e7;border-radius:16px;padding:32px;">
                    <tr>
                        <td>
                            <p style="margin:0;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#71717a;">
                                SONEX · Portal Proyek Terenkripsi
                            </p>
                            <h1 style="margin:8px 0 0;font-size:20px;font-weight:700;color:#09090b;">
                                Verifikasi Satu Kali Perangkat Klien
                            </h1>
                            <p style="margin:16px 0 0;font-size:14px;line-height:1.6;color:#3f3f46;">
                                Halo <strong>{{ $clientName }}</strong>, gunakan kode 6 digit berikut untuk membuka akses ruang chat terenkripsi End-to-End dan progres proyek <strong>{{ $projectTitle }}</strong> bersama <strong>{{ $freelancerName }}</strong>:
                            </p>

                            <div style="margin:24px 0;padding:20px;background-color:#fafafa;border:1px solid #e4e4e7;border-radius:12px;text-align:center;">
                                <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:32px;font-weight:700;letter-spacing:0.25em;color:#09090b;">
                                    {{ $code }}
                                </span>
                            </div>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#71717a;">
                                Kode ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong>. Setelah berhasil diverifikasi satu kali, perangkat/browser Anda akan tersimpan otomatis sehingga tidak perlu meminta kode ulang pada kunjungan berikutnya.
                            </p>
                            <p style="margin:12px 0 0;font-size:12px;line-height:1.6;color:#a1a1aa;">
                                Jika Anda tidak merasa membuka link proyek ini, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
