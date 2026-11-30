<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Booking Received — Cleanatdoorstep Admin</title>
</head>
<body style="margin:0; padding:0; background-color:#0f172a; font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0f172a; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 12px 36px rgba(0,0,0,0.25); max-width:600px; width:100%;">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-bottom:4px solid #3b82f6; padding:32px 32px; text-align:left;">
                            <div style="display:inline-block; background:rgba(59,130,246,0.2); border:1px solid rgba(59,130,246,0.4); border-radius:20px; padding:4px 14px; margin-bottom:12px;">
                                <span style="color:#60a5fa; font-size:11px; font-weight:800; letter-spacing:1px; text-transform:uppercase;">
                                    🛡️ Admin Notification
                                </span>
                            </div>
                            <h1 style="margin:0 0 6px; color:#ffffff; font-size:22px; font-weight:800; letter-spacing:-0.3px;">
                                New Booking Placed [#CW-{{ $booking->id }}]
                            </h1>
                            <p style="margin:0; color:#94a3b8; font-size:14px;">
                                Placed on {{ $booking->created_at ? $booking->created_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A') }}
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:32px;">
                            <!-- Fast KPI Stats -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
                                <tr>
                                    <td width="32%" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center;">
                                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:4px;">Order Value</div>
                                        <div style="font-size:18px; font-weight:800; color:#0284c7;">₹{{ number_format($booking->total_price, 2) }}</div>
                                    </td>
                                    <td width="2%"></td>
                                    <td width="32%" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center;">
                                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:4px;">Payment</div>
                                        <div style="font-size:14px; font-weight:800; color:{{ $booking->payment_status === 'paid' ? '#15803d' : '#b45309' }}; text-transform:uppercase;">
                                            {{ $booking->payment_status }}
                                        </div>
                                    </td>
                                    <td width="2%"></td>
                                    <td width="32%" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center;">
                                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:4px;">Method</div>
                                        <div style="font-size:13px; font-weight:800; color:#0f172a; text-transform:uppercase;">{{ $booking->payment_method }}</div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Customer & Center Details Table -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; margin-bottom:24px;">
                                <tr style="background:#f8fafc;">
                                    <th colspan="2" style="padding:10px 16px; text-align:left; font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; border-bottom:1px solid #e2e8f0;">
                                        👤 Customer Information
                                    </th>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; width:40%; border-bottom:1px solid #f1f5f9;">Name:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $customer->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Phone:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0284c7; border-bottom:1px solid #f1f5f9;">
                                        <a href="tel:{{ $customer->phone ?? '' }}" style="color:#0284c7; text-decoration:none;">{{ $customer->phone ?? 'N/A' }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Email:</td>
                                    <td style="padding:8px 16px; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $customer->email ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Service Address:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $booking->address }}</td>
                                </tr>

                                <tr style="background:#f8fafc;">
                                    <th colspan="2" style="padding:10px 16px; text-align:left; font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; border-top:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0;">
                                        🚗 Service & Franchisee Overview
                                    </th>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Franchisee Center:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $franchisee->center_name ?? 'N/A' }} ({{ $franchisee->city ?? '' }})</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Scheduled Date:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Slot Window:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0284c7; border-bottom:1px solid #f1f5f9;">{{ $booking->slot_time }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Vehicle:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">
                                        {{ $vehicle->make_model ?? 'Vehicle' }} {{ $vehicle->plate_number ? '('.$vehicle->plate_number.')' : '' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b;">Package:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a;">{{ $package->name ?? 'Standard Package' }}</td>
                                </tr>
                            </table>

                            <!-- Action CTA -->
                            <div style="text-align:center;">
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:#0f172a; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none; padding:12px 28px; border-radius:8px; border:1px solid #334155;">
                                    View in Admin Portal →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center;">
                            <p style="margin:0; color:#94a3b8; font-size:12px;">
                                Cleanatdoorstep Automated Admin System • Confidential
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
