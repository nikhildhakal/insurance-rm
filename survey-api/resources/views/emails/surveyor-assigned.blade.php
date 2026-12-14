<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $companyName }} SURVEYOR APPOINTMENT</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:Arial,sans-serif;color:#222;">
<div style="max-width:720px;margin:0 auto;padding:32px 16px;">
    <div style="text-align:center;font-size:22px;font-weight:700;margin-bottom:24px;">
        {{ $companyName }}
    </div>

    <div style="background:#fff;padding:32px 36px;border-radius:4px;line-height:1.6;">
        <p style="margin:0 0 18px;">This is system generated email. For further information please refer the following details.</p>

        <p style="margin:0 0 6px;">{{ $companyName }} Ltd.</p>
        <p style="margin:0 0 6px;">Head Office Branch, Random Place, Kathmandu</p>
        <p style="margin:0 0 6px;">Telephone: 01-0000000 ,Fax: +977-1-0000000</p>
        <p style="margin:0 0 18px;">Email: {{ $contactEmail }}</p>

        <p style="margin:0 0 18px;">
            Dear {{ $surveyor->name }},<br>
            {{ $client->c_name }} has been assigned to you.<br>
            Claim No: {{ $claim->claim_no ?? '-' }}
        </p>

        <p style="margin:0 0 18px;">
            Disclaimer: This email and any attachments may contain confidential and/or privileged information for the sole use of the intended recipient. Any review, use, distribution or disclosure by others is strictly prohibited. If you are not the intended recipient (or authorized to receive information for the intended recipient), please contact the sender by reply email and delete all copies of this message and any attachments.
        </p>
    </div>
</div>
</body>
</html>
