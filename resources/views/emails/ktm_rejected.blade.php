<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi KTM Ditolak - Lungsur.in</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F8FAFC; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1E293B;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #F8FAFC; padding: 40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width: 540px; background-color: #FFFFFF; border-radius: 24px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); border: 1px solid #E2E8F0; overflow: hidden; text-align: left;" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding: 36px 36px 20px; background: linear-gradient(135deg, #B91C1C 0%, #DC2626 100%); text-align: center;">
                            <div style="display: inline-block; background-color: #FFFFFF; padding: 8px 18px; border-radius: 16px; margin-bottom: 16px;">
                                <span style="font-size: 20px; font-weight: 900; color: #0F172A; letter-spacing: -0.5px;">
                                    Lungsur<span style="color: #2563EB;">.in</span>
                                </span>
                            </div>
                            <h1 style="margin: 0; color: #FFFFFF; font-size: 22px; font-weight: 800; letter-spacing: -0.5px;">
                                Verifikasi KTM Ditolak
                            </h1>
                            <p style="margin: 8px 0 0; color: #FEE2E2; font-size: 13px; font-weight: 500;">
                                Silakan Perbaiki Data &amp; Daftar Ulang
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 32px 36px;">
                            <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6; color: #334155;">
                                Halo, <strong>{{ $name }}</strong>!
                            </p>
                            <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #475569;">
                                Mohon maaf, pengajuan verifikasi Kartu Tanda Mahasiswa (KTM) Anda di <strong>Lungsur.in</strong> belum dapat disetujui oleh administrator dengan alasan berikut:
                            </p>

                            <div style="background-color: #FEF2F2; border-left: 4px solid #DC2626; padding: 14px 16px; border-radius: 8px; margin: 16px 0;">
                                <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #991B1B;">
                                    <strong>Alasan Penolakan:</strong><br>
                                    {{ $rejectionReason }}
                                </p>
                            </div>

                            <div style="background-color: #FFFBEB; border-left: 4px solid #F59E0B; padding: 14px 16px; border-radius: 8px; margin: 16px 0;">
                                <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #92400E;">
                                    <strong>Perintah Daftar Ulang:</strong> Anda dapat langsung mendaftar ulang menggunakan alamat email yang sama dengan mengunggah foto KTM yang jelas, tidak buram, dan sesuai data identitas.
                                </p>
                            </div>

                            <div style="text-align: center; margin: 26px 0 18px;">
                                <a href="{{ $registerUrl }}" style="display: inline-block; background-color: #2563EB; color: #FFFFFF; font-weight: 700; font-size: 14px; text-decoration: none; padding: 14px 28px; border-radius: 12px;">
                                    Daftar Ulang Sekarang
                                </a>
                            </div>

                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #64748B;">
                                Pastikan nama lengkap dan foto KTM terbaca dengan jelas saat mendaftar ulang.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 36px; background-color: #F8FAFC; border-top: 1px solid #E2E8F0; text-align: center;">
                            <p style="margin: 0; font-size: 12px; color: #94A3B8; font-weight: 500;">
                                &copy; {{ date('Y') }} Lungsur.in &bull; Platform Mahasiswa Malang
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
