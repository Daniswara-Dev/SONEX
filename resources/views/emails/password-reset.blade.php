<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Atur Ulang Kata Sandi SONEX</title>
</head>
<body style="margin:0;padding:0;background-color:#FFFBF4;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1C1B1B;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#FFFFFF;border:2px solid #1C1B1B;border-radius:18px;padding:32px;">
                    <tr>
                        <td>
                            <p style="margin:0;font-size:11px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#77716C;">
                                SONEX · Keamanan Akun Workspace
                            </p>
                            <h1 style="margin:8px 0 0;font-size:21px;font-weight:900;color:#1C1B1B;">
                                Atur Ulang Kata Sandi
                            </h1>
                            <p style="margin:16px 0 0;font-size:14px;line-height:1.65;color:#4D4844;">
                                Halo <strong>{{ $userName }}</strong>, kami menerima permintaan untuk mengatur ulang kata sandi akun <strong>SONEX</strong> Anda. Klik tombol di bawah ini untuk membuat kata sandi baru:
                            </p>

                            <div style="margin:26px 0;text-align:center;">
                                <a href="{{ $resetUrl }}" style="display:inline-block;padding:13px 26px;background-color:#FF7E67;color:#1C1B1B;font-size:14px;font-weight:900;text-decoration:none;border:2px solid #1C1B1B;border-radius:12px;">
                                    Atur Kata Sandi Baru
                                </a>
                            </div>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#4D4844;">
                                Tautan ini hanya berlaku satu kali selama <strong>{{ $expiresInMinutes }} menit</strong>. Perubahan ini hanya mengubah kata sandi akun SONEX Anda dan <strong>tidak mengubah</strong> kata sandi akun email Anda.
                            </p>

                            <div style="margin:18px 0 0;padding:12px 14px;background-color:#FFF5D6;border:1px solid #1C1B1B;border-radius:10px;">
                                <p style="margin:0 0 6px;font-size:11px;font-weight:700;color:#1C1B1B;">
                                    Jika tombol tidak dapat diklik, salin tautan berikut ke peramban Anda:
                                </p>
                                <p style="margin:0;font-size:11px;line-height:1.5;word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#4D4844;">
                                    {{ $resetUrl }}
                                </p>
                            </div>

                            <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#77716C;">
                                Jika Anda tidak pernah meminta reset kata sandi, abaikan email ini — akun SONEX Anda tetap aman.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
