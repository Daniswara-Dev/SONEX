<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Undangan Portal Proyek SONEX</title>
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
                                Undangan Portal Proyek
                            </h1>
                            <p style="margin:16px 0 0;font-size:14px;line-height:1.6;color:#3f3f46;">
                                Halo <strong>{{ $clientName }}</strong>, <strong>{{ $freelancerName }}</strong> mengundang Anda untuk membuka portal proyek <strong>{{ $projectTitle }}</strong>.
                            </p>
                            <p style="margin:12px 0 0;font-size:14px;line-height:1.6;color:#3f3f46;">
                                Buka link berikut untuk masuk ke portal proyek, melihat progres, dan berkomunikasi melalui chat terenkripsi End-to-End:
                            </p>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px 0;">
                                <tr>
                                    <td style="border-radius:10px;background-color:#09090b;">
                                        <a href="{{ $portalUrl }}" style="display:inline-block;padding:14px 24px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">
                                            Buka Portal Proyek
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#71717a;">
                                Saat link dibuka, sistem SONEX akan otomatis mengirimkan kode verifikasi 6 digit ke email klien resmi yang terdaftar. Anda cukup memasukkan kode tersebut untuk mengaktifkan akses perangkat ini.
                            </p>
                            <p style="margin:12px 0 0;font-size:12px;line-height:1.6;color:#71717a;">
                                Link undangan ini berlaku selama <strong>{{ $expiresInDays }} hari</strong>. Jangan bagikan link ini kepada orang lain.
                            </p>
                            <p style="margin:12px 0 0;font-size:12px;line-height:1.6;color:#a1a1aa;">
                                Jika tautan tombol tidak dapat diklik, salin dan buka alamat berikut di browser Anda:<br>
                                <span style="word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#52525b;">{{ $portalUrl }}</span>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
