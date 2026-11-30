<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Wash Starting in 30 Mins — Cleanatdoorstep Admin</title>
</head>
<body style="margin:0; padding:0; background-color:#0f172a; font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0f172a; padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 12px 36px rgba(0,0,0,0.25); max-width:600px; width:100%;">
                    
                    <!-- Header Banner -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-bottom:4px solid #0284c7; padding:32px 32px; text-align:left;">
                            <div style="display:inline-block; background:rgba(2,132,199,0.2); border:1px solid rgba(2,132,199,0.4); border-radius:20px; padding:4px 14px; margin-bottom:12px;">
                                <span style="color:#38bdf8; font-size:11px; font-weight:800; letter-spacing:1px; text-transform:uppercase;">
                                    ⏰ Subscription Dispatch Alert
                                </span>
                            </div>
                            <h1 style="margin:0 0 6px; color:#ffffff; font-size:22px; font-weight:800; letter-spacing:-0.3px;">
                                Wash #{{ $washNumber }} of {{ $totalWashes }} Starting in 30 Mins
                            </h1>
                            <p style="margin:0; color:#94a3b8; font-size:14px;">
                                Customer: <strong>{{ $customer->name ?? 'Customer' }}</strong> • Plan: <strong>{{ $package->name ?? 'Subscription' }}</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:32px;">
                            <!-- Progress Stats -->
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px 20px; margin-bottom:24px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <span style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase;">Plan Wash Cycle</span>
                                    <span style="font-size:13px; font-weight:800; color:#0284c7;">Wash {{ $washNumber }} of {{ $totalWashes }}</span>
                                </div>
                                @php
                                    $pct = $totalWashes > 0 ? min(100, max(5, round(($washNumber / $totalWashes) * 100))) : 0;
                                @endphp
                                <div style="background:#e2e8f0; height:8px; border-radius:6px; overflow:hidden;">
                                    <div style="background:linear-gradient(90deg, #0284c7 0%, #3b82f6 100%); width:{{ $pct }}%; height:100%; border-radius:6px;"></div>
                                </div>
                            </div>

                            <!-- Upcoming Wash Card -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; margin-bottom:24px;">
                                <tr style="background:#f8fafc;">
                                    <th colspan="2" style="padding:10px 16px; text-align:left; font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; border-bottom:1px solid #e2e8f0;">
                                        ⚡ Upcoming Wash #{{ $washNumber }} Overview
                                    </th>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; width:40%; border-bottom:1px solid #f1f5f9;">Booking ID:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">#CW-{{ $booking->id }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Scheduled Date & Slot:</td>
                                    <td style="padding:8px 16px; font-weight:800; color:#0284c7; border-bottom:1px solid #f1f5f9;">
                                        {{ \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') }} • {{ $booking->slot_time }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Customer:</td>
                                    <td style="padding:8px 16px; font-weight:700; color:#0f172a; border-bottom:1px solid #f1f5f9;">
                                        {{ $customer->name ?? 'Customer' }} ({{ $customer->phone ?? 'N/A' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Franchisee Center:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">{{ $franchisee->center_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b; border-bottom:1px solid #f1f5f9;">Vehicle:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a; border-bottom:1px solid #f1f5f9;">
                                        {{ $vehicle->make_model ?? 'Vehicle' }} {{ $vehicle->plate_number ? '('.$vehicle->plate_number.')' : '' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 16px; color:#64748b;">Service Address:</td>
                                    <td style="padding:8px 16px; font-weight:600; color:#0f172a;">{{ $booking->address }}</td>
                                </tr>
                            </table>

                            @if(!empty($previousWashes) && count($previousWashes) > 0)
                            <!-- Previous Washes Log -->
                            <div style="margin-bottom:24px;">
                                <div style="font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:10px;">
                                    📜 Plan Wash History ({{ count($previousWashes) }} Previous Wash(es))
                                </div>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                                    <tr style="background:#f1f5f9; color:#475569; font-weight:700; font-size:11px;">
                                        <th style="padding:8px 12px; text-align:left;">Wash #</th>
                                        <th style="padding:8px 12px; text-align:left;">Date</th>
                                        <th style="padding:8px 12px; text-align:left;">Slot</th>
                                        <th style="padding:8px 12px; text-align:right;">Status</th>
                                    </tr>
                                    @foreach($previousWashes as $prev)
                                    <tr style="border-top:1px solid #f1f5f9;">
                                        <td style="padding:8px 12px; font-weight:700; color:#0f172a;">Wash #{{ $prev['wash_number'] ?? $loop->iteration }}</td>
                                        <td style="padding:8px 12px; color:#475569;">{{ $prev['date'] ?? '' }}</td>
                                        <td style="padding:8px 12px; color:#64748b;">{{ $prev['slot_time'] ?? '' }}</td>
                                        <td align="right" style="padding:8px 12px;">
                                            @if(($prev['status'] ?? '') === 'completed')
                                                <span style="background:#dcfce7; color:#15803d; font-weight:700; font-size:11px; padding:2px 8px; border-radius:8px;">COMPLETED</span>
                                            @else
                                                <span style="background:#f1f5f9; color:#64748b; font-weight:600; font-size:11px; padding:2px 8px; border-radius:8px;">{{ strtoupper($prev['status'] ?? '') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </table>
                            </div>
                            @endif

                            <!-- CTA -->
                            <div style="text-align:center;">
                                <a href="{{ $portalUrl }}" style="display:inline-block; background:#0f172a; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none; padding:12px 28px; border-radius:8px; border:1px solid #334155;">
                                    Manage in Admin Panel →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center;">
                            <p style="margin:0; color:#94a3b8; font-size:12px;">
                                Cleanatdoorstep Automated Subscription Monitoring System
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
