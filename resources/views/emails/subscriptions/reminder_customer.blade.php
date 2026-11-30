<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Car Wash Starts in 30 Minutes! — Cleanatdoorstep</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.06); max-width:600px; width:100%;">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0ea5e9 0%, #3b82f6 50%, #6366f1 100%); padding:36px 32px; text-align:center;">
                            <!-- Progress Badge -->
                            <div style="display:inline-block; background:rgba(255,255,255,0.22); border:1px solid rgba(255,255,255,0.35); border-radius:24px; padding:6px 16px; margin-bottom:14px;">
                                <span style="color:#ffffff; font-size:13px; font-weight:800; letter-spacing:1px; text-transform:uppercase;">
                                    🚗 Subscription: Wash {{ $washNumber }} of {{ $totalWashes }}
                                </span>
                            </div>
                            <h1 style="margin:0 0 10px; color:#ffffff; font-size:26px; font-weight:800; letter-spacing:-0.5px;">
                                Starting in 30 Minutes! ⏰🧼
                            </h1>
                            <p style="margin:0; color:rgba(255,255,255,0.92); font-size:15px;">
                                Package: <strong>{{ $package->name ?? 'Subscription Plan' }}</strong> ({{ $totalWashes }} Washes Plan)
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:36px 32px 24px;">
                            <h2 style="margin:0 0 12px; color:#0f172a; font-size:22px; font-weight:700;">
                                Hello, {{ $customer->name ?? 'Valued Customer' }}!
                            </h2>
                            <p style="margin:0 0 22px; color:#475569; font-size:15px; line-height:1.6;">
                                This is a quick reminder that <strong>Wash #{{ $washNumber }}</strong> of your <strong>{{ $package->name ?? 'Subscription' }}</strong> plan will begin in approximately <strong>30 minutes</strong>!
                            </p>

                            <!-- Subscription Progress Tracker -->
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:18px 20px; margin-bottom:24px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                                    <span style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase;">Plan Progress</span>
                                    <span style="font-size:13px; font-weight:800; color:#0284c7;">
                                        Wash {{ $washNumber }} of {{ $totalWashes }}
                                    </span>
                                </div>
                                @php
                                    $pct = $totalWashes > 0 ? min(100, max(5, round(($washNumber / $totalWashes) * 100))) : 0;
                                @endphp
                                <div style="background:#e2e8f0; height:8px; border-radius:6px; overflow:hidden;">
                                    <div style="background:linear-gradient(90deg, #0284c7 0%, #3b82f6 100%); width:{{ $pct }}%; height:100%; border-radius:6px;"></div>
                                </div>
                            </div>

                            <!-- Upcoming Wash Card -->
                            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:20px; margin-bottom:24px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #dcfce7; padding-bottom:10px; margin-bottom:12px;">
                                    <span style="font-size:12px; font-weight:800; color:#15803d; text-transform:uppercase; letter-spacing:0.5px;">
                                        ⚡ Upcoming Wash #{{ $washNumber }} Details
                                    </span>
                                    <span style="background:#15803d; color:#ffffff; font-size:11px; font-weight:800; padding:3px 10px; border-radius:12px;">Starts in 30 Mins</span>
                                </div>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                                    <tr>
                                        <td style="padding:6px 0; color:#166534; width:38%;">🗓️ Date:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">{{ \Carbon\Carbon::parse($booking->booking_date)->format('l, d M Y') }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#166534;">⏰ Time Slot:</td>
                                        <td align="right" style="padding:6px 0; font-weight:800; color:#0284c7; font-size:15px;">{{ $booking->slot_time }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#166534;">🚗 Vehicle:</td>
                                        <td align="right" style="padding:6px 0; font-weight:700; color:#0f172a;">
                                            {{ $vehicle->make_model ?? 'Vehicle' }} {{ $vehicle->plate_number ? '('.$vehicle->plate_number.')' : '' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#166534;">📍 Location:</td>
                                        <td align="right" style="padding:6px 0; font-weight:600; color:#0f172a;">{{ $booking->address }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:6px 0; color:#166534;">🏢 Center:</td>
                                        <td align="right" style="padding:6px 0; font-weight:600; color:#0f172a;">{{ $franchisee->center_name ?? 'Cleanatdoorstep Center' }}</td>
                                    </tr>
                                </table>
                            </div>

                            @if(!empty($previousWashes) && count($previousWashes) > 0)
                            <!-- ═══ Previous Wash History ═══ -->
                            <div style="margin-bottom:28px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                    <h3 style="margin:0; font-size:15px; font-weight:700; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px;">
                                        📜 Previous Washes in this Plan
                                    </h3>
                                    <span style="font-size:12px; color:#64748b; font-weight:600;">
                                        {{ count($previousWashes) }} wash(es) completed
                                    </span>
                                </div>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                                    <tr style="background:#f1f5f9; color:#475569; font-weight:700; text-transform:uppercase; font-size:11px;">
                                        <th style="padding:10px 12px; text-align:left;">Wash #</th>
                                        <th style="padding:10px 12px; text-align:left;">Date</th>
                                        <th style="padding:10px 12px; text-align:left;">Slot</th>
                                        <th style="padding:10px 12px; text-align:right;">Status</th>
                                    </tr>
                                    @foreach($previousWashes as $prev)
                                    <tr style="border-top:1px solid #f1f5f9;">
                                        <td style="padding:10px 12px; font-weight:700; color:#0f172a;">
                                            Wash #{{ $prev['wash_number'] ?? $loop->iteration }}
                                        </td>
                                        <td style="padding:10px 12px; color:#475569;">
                                            {{ $prev['date'] ?? '' }}
                                        </td>
                                        <td style="padding:10px 12px; color:#64748b;">
                                            {{ $prev['slot_time'] ?? '' }}
                                        </td>
                                        <td align="right" style="padding:10px 12px;">
                                            @if(($prev['status'] ?? '') === 'completed')
                                                <span style="background:#dcfce7; color:#15803d; font-weight:700; font-size:11px; padding:3px 8px; border-radius:10px;">COMPLETED ✅</span>
                                            @else
                                                <span style="background:#f1f5f9; color:#64748b; font-weight:600; font-size:11px; padding:3px 8px; border-radius:10px;">{{ strtoupper($prev['status'] ?? 'RECORDED') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </table>
                            </div>
                            @endif

                            <!-- Preparation Checklist -->
                            <div style="background:#eff6ff; border-left:4px solid #3b82f6; border-radius:0 8px 8px 0; padding:14px 18px; margin-bottom:28px;">
                                <p style="margin:0 0 6px; color:#1e40af; font-size:13px; font-weight:700;">🚗 Ready for Your Wash:</p>
                                <p style="margin:0; color:#3b82f6; font-size:13px; line-height:1.5;">
                                    Please ensure your vehicle is parked in an accessible spot and vehicle keys are accessible. Our doorstep technician will reach you shortly.
                                </p>
                            </div>

                            <!-- CTA Button -->
                            <div style="text-align:center; margin-bottom:16px;">
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:linear-gradient(135deg, #0284c7 0%, #2563eb 100%); color:#ffffff; font-size:15px; font-weight:700; text-decoration:none; padding:14px 32px; border-radius:30px; box-shadow:0 4px 15px rgba(37,99,235,0.25);">
                                    Track Wash in Customer App →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:24px 32px; text-align:center;">
                            <p style="margin:0 0 6px; color:#64748b; font-size:13px;">
                                Need to reschedule? Please visit your Cleanatdoorstep account dashboard.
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
