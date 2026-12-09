<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', config('app.name'))</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F3FB; font-family:'Outfit', 'Segoe UI', Helvetica, Arial, sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F7F3FB; padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 2px 12px rgba(91,42,134,0.08);">

                {{-- Accent bar --}}
                <tr>
                    <td style="height:6px; background:#5B2A86; background:linear-gradient(90deg,#C9A8EA,#5B2A86);"></td>
                </tr>

                {{-- Header / logo --}}
                <tr>
                    <td align="center" style="padding:32px 32px 16px;">
                        <img src="{{ asset('imgs/brand/radagile-horizontal-color@2x.png') }}" alt="radagile.com" width="220" style="display:block; max-width:220px; height:auto;">
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:8px 40px 32px; color:#2B2433; font-size:16px; line-height:1.6;">
                        @yield('content')
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="padding:20px 40px; background-color:#FBF8FD; border-top:1px solid #E6DDF0;" align="center">
                        <p style="margin:0; font-size:12px; color:#6B6378;">
                            &copy; {{ date('Y') }} Radagile.com &mdash; A New Era of Team Growth
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>

</body>
</html>
