<!DOCTYPE html>
<html>

<body style="font-family: Arial, sans-serif; color:#222; line-height:1.5;">

    <p><strong>Surveyor Deputation Notice</strong></p>

    <p>Surveyor: <strong>{{ $surveyor->name }} (ID: {{ $surveyor->id }})</strong></p>
    <p>Claim: <strong>#{{ $claim->claim_no }}</strong></p>
    <p>Client: <strong>{{ $claim->client->c_name ?? '-' }}</strong></p>
    <p>Deputed By: <strong>{{ $deputedBy->name }}</strong></p>
    <p>Deputation Date & Time: <strong>{{ $claim->deputation_date }} {{ $claim->deputation_time ?? '' }}</strong></p>

    <p>This claim has been assigned to the above surveyor for assessment.</p>

</body>

</html>