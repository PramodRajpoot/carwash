<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed — Cleanatdoorstep</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.06); max-width:600px; width:100%;">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0ea5e9 0%, #3b82f6 50%, #6366f1 100%); padding:36px 32px; text-align:center;">
                            <div style="display:inline-block; background:rgba(255,255,255,0.18); border:1px solid rgba(255,255,255,0.3); border-radius:24px; padding:6px 16px; margin-bottom:14px;">
                                <span style="color:#ffffff; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                                    ✨ Cleanatdoorstep Booking
                                </span>
                            </div>
                            <h1 style="margin:0 0 10px; color:#ffffff; font-size:26px; font-weight:800; letter-spacing:-0.5px;">
                                Booking Confirmed! 🚗🧼
                            </h1>
                            <p style="margin:0; color:rgba(255,255,255,0.92); font-size:15px; font-weight:400;">
                                Reference: <strong>#CW-{{ $booking->id }}</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:36px 32px 24px;">
                            <p style="margin:0 0 4px; color:#6366f1; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:1px;">
                                Order Confirmation 👋
                            </p>
                            <h2 style="margin:0 0 16px; color:#0f172a; font-size:22px; font-weight:700;">
                                Hello, {{ $customer->name ?? 'Valued Customer' }}!
                            </h2>
                            <p style="margin:0 0 24px; color:#475569; font-size:15px; line-height:1.6;">
                                Thank you for choosing Cleanatdoorstep! Your doorstep car wash appointment is confirmed. Our doorstep expert washer will visit your location during the designated time slot.
                            </p>

                            <!-- Appointment Highlights Box -->
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-bottom:24px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:12px; margin-bottom:12px;">
                                    <span style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.5px;">📅 Appointment Schedule</span>
                                    <span style="background:#dcfce7; color:#15803d; font-size:12px; font-weight:700; padding:4px 10px; border-radius:12px; text-transform:uppercase;">Confirmed</span>
                                </div>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b; width:40%;">🗓️ Date:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">{{ \Carbon\Carbon::parse($booking->booking_date)->format('l, d M Y') }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">⏰ Slot Time:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0284c7;">{{ $booking->slot_time }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">🚗 Vehicle:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">
                                            {{ $vehicle->make_model ?? 'Vehicle' }} {{ $vehicle->plate_number ? '('.$vehicle->plate_number.')' : '' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">📦 Package:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">{{ $package->name ?? 'Standard Package' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#64748b;">🏢 Service Center:</td>
                                        <td align="right" style="padding:6px 0; font-weight:600; color:#0f172a;">{{ $franchisee->center_name ?? 'Cleanatdoorstep Center' }}</td>
                                    </tr>
                                </table>
                            </div>

                            <!-- Address & Payment Details Table -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px; margin-bottom:24px; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
                                <tr style="background:#f1f5f9;">
                                    <th colspan="2" style="padding:10px 16px; text-align:left; font-size:12px; font-weight:700; color:#475569; text-transform:uppercase;">
                                        📍 Location & Payment Breakdown
                                    </th>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; color:#64748b; border-bottom:1px solid #f1f5f9; width:40%;">Service Address:</td>
                                    <td style="padding:12px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $booking->address }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Payment Mode:</td>
                                    <td style="padding:10px 16px; font-weight:700; color:#0f172a; text-transform:uppercase; border-bottom:1px solid #f1f5f9;">
                                        {{ $booking->payment_method === 'cod' ? 'Cash on Delivery (COD)' : ($booking->payment_method === 'subscription' ? 'Subscription Plan' : 'Online Payment') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Payment Status:</td>
                                    <td style="padding:10px 16px; border-bottom:1px solid #f1f5f9;">
                                        @if($booking->payment_status === 'paid')
                                            <span style="background:#dcfce7; color:#15803d; font-weight:700; font-size:12px; padding:3px 8px; border-radius:8px;">PAID (₹{{ number_format($booking->paid_amount, 2) }})</span>
                                        @elseif($booking->payment_status === 'partially_paid')
                                            <span style="background:#fef3c7; color:#b45309; font-weight:700; font-size:12px; padding:3px 8px; border-radius:8px;">PARTIAL PAID (₹{{ number_format($booking->paid_amount, 2) }})</span>
                                        @else
                                            <span style="background:#f1f5f9; color:#475569; font-weight:700; font-size:12px; padding:3px 8px; border-radius:8px;">{{ strtoupper($booking->payment_status) }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; color:#0f172a; font-weight:700; font-size:15px; background:#fafafa;">Total Amount:</td>
                                    <td style="padding:12px 16px; font-weight:800; font-size:17px; color:#0284c7; background:#fafafa;">₹{{ number_format($booking->total_price, 2) }}</td>
                                </tr>
                            </table>

                            <!-- Important Checklist -->
                            <div style="background:#eff6ff; border-left:4px solid #3b82f6; border-radius:0 8px 8px 0; padding:14px 18px; margin-bottom:28px;">
                                <p style="margin:0 0 6px; color:#1e40af; font-size:13px; font-weight:700;">💡 Friendly Reminder:</p>
                                <p style="margin:0; color:#3b82f6; font-size:13px; line-height:1.5;">
                                    Please ensure your vehicle is parked in an accessible spot with space for cleaning. Our team will contact you upon arrival.
                                </p>
                            </div>

                            <!-- CTA Button -->
                            <div style="text-align:center; margin-bottom:20px;">
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:linear-gradient(135deg, #0284c7 0%, #2563eb 100%); color:#ffffff; font-size:15px; font-weight:700; text-decoration:none; padding:14px 32px; border-radius:30px; box-shadow:0 4px 15px rgba(37,99,235,0.25);">
                                    View My Booking Details →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:24px 32px; text-align:center;">
                            <p style="margin:0 0 6px; color:#64748b; font-size:13px;">
                                Questions or need help? Reach out at <a href="mailto:support@cleanatdoorstep.com" style="color:#0284c7; text-decoration:none; font-weight:600;">support@cleanatdoorstep.com</a>
                            </p>
                            <p style="margin:0; color:#94a3b8; font-size:12px;">
                                © {{ date('Y') }} Cleanatdoorstep. All rights reserved. Doorstep Auto Care Made Effortless.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
