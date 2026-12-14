<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
</head>

<body style="font-family: Arial, sans-serif; color:#222; line-height:1.8;">

    <p>नमस्कार {{ $client->c_name }},</p>

    <p><strong>विषय (Subject):</strong> दस्तावेज [Document] अपलोड गर्न अनुरोध</p>

    <p>तपाईंको दावी [Claim] मूल्यांकनको लागि हामीले निम्न सर्भेयर [Surveyor] नियुक्त गरेका छौँ:</p>

    <p style="background:#f5f5f5; padding:10px;">
        <strong>सर्भेयर नाम (Surveyor Name):</strong> {{ $surveyor->name }}<br>
        <strong>सर्भेयर आईडी (Surveyor ID):</strong> {{ $surveyor->id }}<br>
        <strong>सम्पर्क नम्बर (Contact No.):</strong> {{ $surveyor->phone ?? '-' }}
    </p>

    <p>कृपया तलको लिङ्क मा क्लिक गरेर आवश्यक दस्तावेज [Documents] अपलोड गर्नु होला।</p>

    <p style="text-align:center; margin:20px 0;">
        <a href="{{ $uploadLink }}" style="background:#007bff; color:white; padding:12px 24px; text-decoration:none; border-radius:5px; display:inline-block;">
            दस्तावेज अपलोड गर्नु होला [Upload Documents]
        </a>
    </p>

    <p>यो काम समय मा गर्नु भएमा हामीको दावी प्रक्रिया [Claim Process] चाडो अगाडि बढ्नेछ।</p>

    <p>यदि तपाईंलाई कुनै समस्या भएमा हामीको सर्वेक्षक (Surveyor) विभागसँग सम्पर्क गर्नु होला: {{ config('mail.from.address') }}</p>

    <p>धन्यवाद,<br>
        {{ config('app.name') }} Ltd.
    </p>

</body>

</html>