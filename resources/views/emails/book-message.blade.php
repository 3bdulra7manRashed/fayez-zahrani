<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>رسالة جديدة من المكتبة</title>
</head>
<body dir="rtl" style="margin:0;padding:0;background:#FAFBF8;color:#1F2937;font-family:Cairo,Tahoma,Arial,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFBF8" dir="rtl">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FFFFFF"
                    style="max-width:600px;border:1px solid #E7ECE8;border-radius:16px;border-spacing:0;" dir="rtl">
                    <tr>
                        <td align="right" bgcolor="#1F5D43" style="padding:24px;color:#FFFFFF;border-top:4px solid #D4AF37;border-radius:15px 15px 0 0;">
                            <p style="margin:0 0 8px;font-size:14px;line-height:1.7;">مكتبة فايز بن سعيد الزهراني</p>
                            <h1 style="margin:0;font-size:24px;line-height:1.5;">رسالة جديدة من قارئ</h1>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" style="padding:24px;">
                            <p style="margin:0 0 16px;font-size:16px;line-height:1.8;">
                                بخصوص كتاب <strong style="color:#1F5D43;">{{ $bookMessage->book->title }}</strong>
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFBF8"
                                style="border:1px solid #E7ECE8;border-radius:12px;">
                                <tr>
                                    <td align="right" style="padding:16px;font-size:14px;line-height:1.8;overflow-wrap:anywhere;">
                                        <strong>{{ $bookMessage->name }}</strong><br>
                                        <span dir="ltr" style="color:#6B7280;">{{ $bookMessage->email }}</span><br>
                                        <span style="color:#6B7280;">تاريخ الرسالة <span dir="ltr">{{ $bookMessage->created_at->format('Y-m-d H:i T') }}</span></span>
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:24px 0 8px;color:#1F5D43;font-size:16px;line-height:1.6;">نص الرسالة</h2>
                            <p dir="auto" style="margin:0;color:#1F2937;font-size:16px;line-height:1.9;overflow-wrap:anywhere;word-wrap:break-word;">{!! nl2br(e($bookMessage->message)) !!}</p>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin-top:24px;">
                                <tr>
                                    <td bgcolor="#1F5D43" style="border-radius:8px;mso-padding-alt:12px 20px;">
                                        <a href="{{ $bookMessage->replyUrl() }}" style="display:inline-block;padding:12px 20px;color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:bold;line-height:1.5;">ردّ على المرسل</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:12px 0 0;color:#6B7280;font-size:13px;line-height:1.8;">
                                يمكنك أيضًا الضغط على «رد» في بريدك لمراسلة القارئ مباشرة.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="right" style="padding:16px 24px;border-top:1px solid #E7ECE8;">
                            <a href="{{ route('admin.messages.index') }}" style="color:#1F5D43;font-size:14px;font-weight:bold;line-height:1.8;">عرض الرسائل في لوحة التحكم</a>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
