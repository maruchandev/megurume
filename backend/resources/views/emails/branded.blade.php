<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin: 0; background: #faf8f4; color: #292524; font-family: Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background: #faf8f4;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                    style="max-width: 560px; background: #ffffff; border: 1px solid #e7e5e4;">
                    <tr>
                        <td style="padding: 20px 24px; border-top: 4px solid #92400e; border-bottom: 1px solid #e7e5e4;">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="" width="40"
                                    style="width: 40px; height: auto; margin-right: 8px; vertical-align: middle;">
                            @endif
                            <strong style="color: #92400e; font-size: 20px; vertical-align: middle;">メグルメ</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 24px;">
                            <h1 style="margin: 0 0 16px; font-size: 22px; line-height: 1.4;">{{ $subject }}</h1>
                            @section('message')
                                <p style="margin: 0; font-size: 16px; line-height: 1.7;">{!! nl2br(e($body)) !!}</p>
                            @show
                            @if ($actionUrl)
                                <p style="margin: 16px 0 0;">
                                    <a href="{{ $actionUrl }}"
                                        style="display: inline-block; padding: 10px 18px; background: #92400e; color: #ffffff; border-radius: 6px; font-weight: bold; text-decoration: none;"
                                    >@yield('action-label', 'リンクを開く')</a>
                                </p>
                            @endif
                            @yield('after-action')
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
