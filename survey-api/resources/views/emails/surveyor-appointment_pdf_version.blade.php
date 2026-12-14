<!doctype html>
<html>
<body style="font-family: Arial, sans-serif; color:#222; line-height:1.5;">
<p>This is system generated email. For further information please refer the following details.</p>
<p>{{ config('app.name') }} Ltd.<br>
Head Office Branch, Random Place, Kathmandu<br>
Telephone: 01-0000000 ,Fax: +977-1-0000000<br>
Email: superadmin@gmail.com</p>
<p>Survey date: {{ $assignment['deputation_date'] ?? optional($claim->deputation_date)->toDateString() ?? '-' }} {{ $assignment['deputation_time'] ?? $claim->deputation_time ?? '' }}</p>
<p>Disclaimer: This email and any attachments may contain confidential and/or privileged information for the sole use of the intended recipient. Any review, use, distribution or disclosure by others is strictly prohibited. If you are not the intended recipient (or authorized to receive information for the intended recipient), please contact the sender by reply email and delete all copies of this message and any attachments.</p>
</body>
</html>
