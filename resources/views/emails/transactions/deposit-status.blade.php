<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;">

<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    {{ $pending ? 'Your deposit of ' . $amount . ' has been received and is pending confirmation.' : 'Your deposit of ' . $amount . ' has been approved and credited.' }}
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.08);">

                <tr>
                    <td style="background:#0b1f3a;padding:22px 28px;">
                        <div style="font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#f59e0b;font-weight:700;">
                            {{ $siteName }}
                        </div>
                        <div style="font-size:18px;color:#ffffff;font-weight:600;margin-top:4px;">
                            {{ $pending ? 'Deposit notification' : 'Deposit confirmation' }}
                        </div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:28px;">
                        <p style="margin:0 0 6px;font-size:15px;color:#64748b;">Hello {{ $user->name ?: 'there' }},</p>
                        <h1 style="margin:0 0 18px;font-size:21px;line-height:1.3;color:#0b1f3a;font-weight:700;">
                            {{ $heading }}
                        </h1>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                            <tr>
                                <td style="padding:22px;text-align:center;">
                                    <div style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:#64748b;font-weight:600;">Amount</div>
                                    <div style="font-size:30px;font-weight:700;color:#0b1f3a;margin-top:6px;">{{ $amount }}</div>
                                    <div style="display:inline-block;margin-top:12px;padding:5px 12px;border-radius:999px;background:{{ $pending ? '#fef3c7' : '#dcfce7' }};color:{{ $pending ? '#92400e' : '#166534' }};font-size:12px;font-weight:700;">
                                        {{ $status }}
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e2e8f0;">
                            <tr>
                                <td style="padding:12px 0;font-size:13px;color:#64748b;">Reference</td>
                                <td style="padding:12px 0;font-size:13px;color:#0f172a;font-weight:600;text-align:right;">{{ $reference }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Payment method</td>
                                <td style="padding:12px 0;font-size:13px;color:#0f172a;font-weight:600;text-align:right;border-top:1px solid #e2e8f0;">{{ $method }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Date</td>
                                <td style="padding:12px 0;font-size:13px;color:#0f172a;font-weight:600;text-align:right;border-top:1px solid #e2e8f0;">{{ $date }}</td>
                            </tr>
                        </table>

                        <p style="margin:22px 0 0;font-size:14px;line-height:1.65;color:#475569;">
                            @if ($pending)
                                Your deposit is now pending confirmation. Our team reviews deposits during business hours, and you will receive another email as soon as it has been approved and credited to your account.
                            @else
                                Your deposit has been processed and credited to your account.
                            @endif
                        </p>

                        <p style="margin:14px 0 0;font-size:14px;line-height:1.65;color:#475569;">
                            If you did not initiate this transaction, contact us immediately at
                            <a href="mailto:{{ $supportEmail }}" style="color:#0b1f3a;font-weight:600;text-decoration:underline;">{{ $supportEmail }}</a>.
                        </p>

                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:26px 0 0;">
                            <tr>
                                <td style="background:#0b1f3a;border-radius:8px;">
                                    <a href="{{ $siteAddress }}/dashboard/accounthistory" style="display:inline-block;padding:13px 24px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">
                                        View transaction history
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="padding:20px 28px 26px;border-top:1px solid #e2e8f0;background:#fbfdff;">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#94a3b8;">
                            This is an automated message from {{ $siteName }}. Please do not reply to this email.
                            For assistance, write to
                            <a href="mailto:{{ $supportEmail }}" style="color:#475569;text-decoration:underline;">{{ $supportEmail }}</a>.
                        </p>
                        <p style="margin:8px 0 0;font-size:12px;color:#94a3b8;">
                            <a href="{{ $siteAddress }}" style="color:#94a3b8;text-decoration:none;">{{ $siteAddress }}</a>
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>

</body>
</html>
