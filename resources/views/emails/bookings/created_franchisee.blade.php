<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Booking at Your Center — Cleanatdoorstep</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.06); max-width:600px; width:100%;">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0284c7 0%, #0369a1 100%); padding:32px 32px; text-align:left;">
                            <div style="display:inline-block; background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3); border-radius:20px; padding:4px 14px; margin-bottom:10px;">
                                <span style="color:#ffffff; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                                    🏢 Franchisee Operations Alert
                                </span>
                            </div>
                            <h1 style="margin:0 0 6px; color:#ffffff; font-size:22px; font-weight:800; letter-spacing:-0.3px;">
                                New Booking Scheduled [#CW-{{ $booking->id }}]
                            </h1>
                            <p style="margin:0; color:rgba(255,255,255,0.9); font-size:14px;">
                                Center: <strong>{{ $franchisee->center_name ?? 'Your Center' }}</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px; color:#0f172a; font-size:16px; font-weight:600;">
                                Hello {{ $franchisee->user->name ?? $franchisee->center_name ?? 'Partner' }}! A new doorstep wash has been scheduled for your center.
                            </p>

                            <!-- Operational Action Notice -->
                            <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:14px 16px; margin-bottom:20px;">
                                <p style="margin:0 0 4px; color:#92400e; font-size:13px; font-weight:700;">⚡ Action Required:</p>
                                <p style="margin:0; color:#b45309; font-size:13px; line-height:1.45;">
                                    Please assign an active washer from your center to this booking to ensure timely doorstep arrival.
                                </p>
                            </div>

                            <!-- Appointment & Customer Table -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; margin-bottom:24px;">
                                <tr style="background:#f8fafc;">
                                    <th colspan="2" style="padding:10px 16px; text-align:left; font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; border-bottom:1px solid #e2e8f0;">
                                        📅 Wash Appointment
                                    </th>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; width:40%; border-bottom:1px solid #f1f5f9;">Date:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ \Carbon\Carbon::parse($booking->booking_date)->format('l, d M Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Time Slot:</td>
                                    <td style="padding:8px 16px; font-weight:800; color:#0284c7; border-bottom:1px solid #f1f5f9;">{{ $booking->slot_time }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Customer Name:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $customer->name ?? 'Customer' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Customer Phone:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0284c7; border-bottom:1px solid #f1f5f9;">
                                        <a href="tel:{{ $customer->phone ?? '' }}" style="color:#0284c7; text-decoration:none;">{{ $customer->phone ?? 'N/A' }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Service Address:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $booking->address }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Vehicle:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">
                                        {{ $vehicle->make_model ?? 'Vehicle' }} {{ $vehicle->plate_number ? '('.$vehicle->plate_number.')' : '' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Package:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $package->name ?? 'Standard Package' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b;">Water/Electricity:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:{{ $booking->has_water_electricity ? '#15803d' : '#b45309' }};">
                                        {{ $booking->has_water_electricity ? 'Available at customer site' : 'Not available - self equip' }}
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <div style="text-align:center;">
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color:#ffffff; font-size:14px; font-weight:700; text-decoration:none; padding:12px 28px; border-radius:8px;">
                                    Open in Franchisee Portal →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center;">
                            <p style="margin:0; color:#94a3b8; font-size:12px;">
                                Cleanatdoorstep Franchisee Network • Driving Excellence
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
