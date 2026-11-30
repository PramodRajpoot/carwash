<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Car Wash is Complete! — Cleanatdoorstep</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.06); max-width:600px; width:100%;">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #10b981 0%, #059669 100%); padding:36px 32px; text-align:center;">
                            <div style="display:inline-block; background:rgba(255,255,255,0.22); border:1px solid rgba(255,255,255,0.35); border-radius:24px; padding:6px 16px; margin-bottom:14px;">
                                <span style="color:#ffffff; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                                    ✨ Service Completed
                                </span>
                            </div>
                            <h1 style="margin:0 0 10px; color:#ffffff; font-size:26px; font-weight:800; letter-spacing:-0.5px;">
                                Your Car is Sparkling Clean! ✨🚘
                            </h1>
                            <p style="margin:0; color:rgba(255,255,255,0.92); font-size:15px;">
                                Order Reference: <strong>#CW-{{ $booking->id }}</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:36px 32px 24px;">
                            <h2 style="margin:0 0 14px; color:#0f172a; font-size:22px; font-weight:700;">
                                Hello, {{ $customer->name ?? 'Valued Customer' }}!
                            </h2>
                            <p style="margin:0 0 24px; color:#475569; font-size:15px; line-height:1.6;">
                                Great news! Your car wash for <strong>{{ $vehicle->make_model ?? 'your vehicle' }}</strong> has been completed with top-tier care and detailing.
                            </p>

                            <!-- Service Summary Box -->
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-bottom:24px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:12px; margin-bottom:12px;">
                                    <span style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase;">Service Overview</span>
                                    <span style="background:#dcfce7; color:#15803d; font-size:12px; font-weight:700; padding:4px 10px; border-radius:12px;">✅ COMPLETED</span>
                                </div>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b; width:40%;">📦 Service:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">{{ $package->name ?? 'Car Wash Package' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">🚗 Vehicle:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">
                                            {{ $vehicle->make_model ?? 'Vehicle' }} {{ $vehicle->plate_number ? '('.$vehicle->plate_number.')' : '' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">📅 Completed At:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#059669;">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                                    </tr>
                                    @if($washer && $washer->user)
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">🧼 Washed By:</td>
                                        <td align="right" style="padding:6px 0; font-weight:600; color:#0f172a;">{{ $washer->user->name ?? 'Professional Washer' }}</td>
                                    </tr>
                                    @endif
                                    @if(!empty($booking->washer_review))
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">📝 Service Notes:</td>
                                        <td align="right" style="padding:6px 0; font-style:italic; color:#475569;">"{{ $booking->washer_review }}"</td>
                                    </tr>
                                    @endif
                                </table>
                            </div>

                            <!-- Rating & Feedback Box -->
                            <div style="background:#fef3c7; border:1px solid #fde68a; border-radius:12px; padding:18px; text-align:center; margin-bottom:28px;">
                                <h3 style="margin:0 0 6px; color:#92400e; font-size:16px; font-weight:700;">How was your wash experience? ⭐</h3>
                                <p style="margin:0 0 14px; color:#b45309; font-size:13px;">
                                    Your feedback helps us continuously elevate our service quality.
                                </p>
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:#d97706; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none; padding:10px 24px; border-radius:24px;">
                                    Rate & Review Service ★★★★★
                                </a>
                            </div>

                            <!-- CTA Button -->
                            <div style="text-align:center; margin-bottom:12px;">
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:linear-gradient(135deg, #0284c7 0%, #2563eb 100%); color:#ffffff; font-size:15px; font-weight:700; text-decoration:none; padding:14px 32px; border-radius:30px;">
                                    View Service Details & Proof Photos →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:24px 32px; text-align:center;">
                            <p style="margin:0 0 6px; color:#64748b; font-size:13px;">
                                Thank you for trusting Cleanatdoorstep!
                            </p>
                            <p style="margin:0; color:#94a3b8; font-size:12px;">
                                © {{ date('Y') }} Cleanatdoorstep. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
