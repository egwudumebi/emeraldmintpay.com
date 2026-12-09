<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Emerald Mint')</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 12px rgba(15,23,42,0.05);">
                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#042429;padding:24px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <span style="display:inline-block;background-color:#17b889;color:#042429;font-weight:900;font-size:13px;padding:6px 10px;border-radius:8px;letter-spacing:0.06em;">EM</span>
                                        <span style="color:#ffffff;font-weight:800;font-size:16px;letter-spacing:0.04em;margin-left:10px;vertical-align:middle;">EMERALD MINT</span>
                                    </td>
                                    <td align="right" style="vertical-align:middle;">
                                        <span style="color:#6ee7b7;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;">@yield('badge', 'Treasury Notice')</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:32px;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc;padding:20px 32px;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
                                Emerald Mint Pay &middot; Private &amp; Commercial Banking
                            </p>
                            <p style="margin:6px 0 0;font-size:11px;line-height:1.5;color:#94a3b8;">
                                This is an automated transactional notification. Never share your password, transaction PIN, or recovery phrases with anyone.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

