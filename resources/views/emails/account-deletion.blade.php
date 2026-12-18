<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Account Deletion Update - Cleanatdoorstep</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:#0f172a;padding:24px 28px;color:#ffffff;">
                            <h1 style="margin:0;font-size:20px;color:#38bdf8;">Cleanatdoorstep</h1>
                            <p style="margin:6px 0 0;font-size:13px;color:#cbd5e1;">Account &amp; Data Deletion Notice</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;">Hello {{ $deletionRequest->name }},</p>

                            @if($eventType === 'completed')
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
                                    Your account deletion request (Reference: <strong>{{ $deletionRequest->reference_code }}</strong>) has been completed.
                                    Your Cleanatdoorstep account and associated personal profile data have been permanently deleted.
                                </p>
                                <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#475569;">
                                    Note: Financial/GST tax invoice references required for statutory compliance may be retained in archived form for the legally mandated retention period.
                                </p>
                            @elseif($eventType === 'rejected')
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
                                    Your account deletion request (Reference: <strong>{{ $deletionRequest->reference_code }}</strong>) could not be completed at this time.
                                </p>
                                @if($deletionRequest->admin_notes)
                                    <div style="background:#fef2f2;border-left:4px solid #ef4444;padding:12px 14px;margin-bottom:14px;font-size:13px;color:#7f1d1d;">
                                        <strong>Reason / Notes:</strong> {{ $deletionRequest->admin_notes }}
                                    </div>
                                @endif
                            @else
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
                                    We have received your request to delete your Cleanatdoorstep account and associated personal data.
                                </p>
                                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;margin-bottom:16px;font-size:13px;">
                                    <div><strong>Reference ID:</strong> {{ $deletionRequest->reference_code }}</div>
                                    <div style="margin-top:6px;"><strong>Email:</strong> {{ $deletionRequest->email }}</div>
                                    <div style="margin-top:6px;"><strong>Status:</strong> Pending Verification</div>
                                </div>
                                <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#475569;">
                                    Our team will verify and process your request within <strong>7 business days</strong> (and no later than 30 days). You will receive a confirmation email once deletion is complete.
                                </p>
                            @endif

                            <p style="margin:18px 0 0;font-size:13px;color:#64748b;">
                                Need help? Contact us at <a href="mailto:info@cleanatdoorstep.com" style="color:#0284c7;">info@cleanatdoorstep.com</a> or +91 99102 26873.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
