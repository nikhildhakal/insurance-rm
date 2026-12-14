<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
</head>

<body style="font-family: Arial, sans-serif; color:#222; line-height:1.6;">

    <p>Dear {{ $surveyor->name ?? 'Surveyor' }},</p>

    <p>You have been appointed to assess the loss for the below-mentioned insurance claim.
        We request you to conduct the survey and submit your final report at the earliest to
        enable us to settle the claim promptly.</p>

    <p>If you anticipate any difficulties in submitting the report within the timeframe
        specified by insurance regulations, please contact our Customer Care department
        immediately so we can assist you.</p>

    <table style="width:100%; border-collapse:collapse; margin:20px 0;">
        <tr style="background:#f5f5f5;">
            <td style="padding:8px; border:1px solid #ddd;"><strong>Insured Name</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ $claim->client->c_name ?? '-' }}</td>
        </tr>
        <tr>
            <td style="padding:8px; border:1px solid #ddd;"><strong>Insured Contact No.</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ $claim->client->c_phone ?? '-' }}</td>
        </tr>
        <tr style="background:#f5f5f5;">
            <td style="padding:8px; border:1px solid #ddd;"><strong>Claim No.</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ $claim->claim_no ?? '-' }}</td>
        </tr>
        <tr>
            <td style="padding:8px; border:1px solid #ddd;"><strong>Policy No.</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ $claim->policy_no ?? (optional($claim->policyDetail)->policy_no ?? '-') }}</td>
        </tr>
        <tr style="background:#f5f5f5;">
            <td style="padding:8px; border:1px solid #ddd;"><strong>Accident Date</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">
                {{ $claim->created_at ? $claim->created_at->format('Y/m/d') : '-' }}
            </td>
        </tr>
        <tr>
            <td style="padding:8px; border:1px solid #ddd;"><strong>Place of Loss</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ optional($claim->incidentDetail)->place_of_incident ?: ($claim->client->c_address ?? '-') }}</td>
        </tr>
        <tr style="background:#f5f5f5;">
            <td style="padding:8px; border:1px solid #ddd;"><strong>Description</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ $claim->remarks ?: ($claim->loss_reason ?: (optional($claim->damageType)->display_name ?? '-')) }}</td>
        </tr>
        <tr>
            <td style="padding:8px; border:1px solid #ddd;"><strong>Sum Insured</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">
                {{ number_format($claim->estimated_loss ?? 0, 2) }}
            </td>
        </tr>
        <tr style="background:#f5f5f5;">
            <td style="padding:8px; border:1px solid #ddd;"><strong>Surveyor Name</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">
                {{ $surveyor->name }} (ID: {{ $surveyor->id }})
            </td>
        </tr>
        <tr>
            <td style="padding:8px; border:1px solid #ddd;"><strong>Surveyor Contact</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">{{ $surveyor->phone ?? '-' }}</td>
        </tr>
        <tr style="background:#f5f5f5;">
            <td style="padding:8px; border:1px solid #ddd;"><strong>Deputation Date</strong></td>
            <td style="padding:8px; border:1px solid #ddd;">
                @php
                    $depDate = $assignment['deputation_date'] ?? ($claim->deputation_date ?? '-');
                    $depTime = $assignment['deputation_time'] ?? ($claim->deputation_time ?? '');
                @endphp
                {{ $depDate }} {{ $depTime }}
            </td>
        </tr>
    </table>

    <p>Thank you for your prompt assistance.</p>
    <p>Sincerely,</p>

    <p>
        {{ $user->name ?? 'Admin' }} (ID: {{ $user->id ?? '001' }})<br>
        {{ config('app.name') }} Ltd.
    </p>

    <p style="font-size:12px; color:#999; margin-top:20px;">
        <em>This is an automated system-generated email. Please do not reply directly to this message.</em><br>
        © Copyright {{ config('app.name') }} Ltd. All rights reserved.
    </p>

</body>

</html>