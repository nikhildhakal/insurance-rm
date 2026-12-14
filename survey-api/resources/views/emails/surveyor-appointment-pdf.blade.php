<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4;
            margin: 12mm 13mm 14mm;
        }

        body {
            font-family: "Times New Roman", serif;
            font-size: 12px;
            color: #111;
            margin: 0;
        }

        .page {
            width: 100%;
            min-height: 271mm;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
        }

        .header {
            display: table;
            width: 100%;
        }

        .logo-cell {
            display: table-cell;
            width: 78px;
            vertical-align: top;
        }

        .logo {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            border: 2px solid #111;
            background: #f7f7f7;
            display: table-cell;
            text-align: center;
            vertical-align: middle;
            font-size: 26px;
            font-weight: 700;
            color: #d97706;
        }

        .header-cell {
            display: table-cell;
            vertical-align: top;
            padding-left: 10px;
        }

        .company {
            font-size: 18px;
            font-weight: 700;
            line-height: 1.05;
        }

        .meta {
            font-size: 11px;
            line-height: 1.25;
        }

        .title {
            text-align: center;
            font-size: 16px;
            font-weight: 700;
            margin-top: 8px;
        }

        .subtitle {
            text-align: center;
            font-size: 11px;
            margin-top: 2px;
        }

        .rule {
            border-top: 1px solid #222;
            margin: 8px 0 10px;
        }

        .row {
            display: table;
            width: 100%;
        }

        .col {
            display: table-cell;
            vertical-align: top;
        }

        .right {
            text-align: right;
        }

        .bold {
            font-weight: 700;
        }

        .section {
            margin-top: 7px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 2px 0;
            vertical-align: top;
        }

        .label {
            width: 145px;
            font-weight: 700;
            white-space: nowrap;
        }

        .justified {
            text-align: justify;
            line-height: 1.55;
        }

        .footer-wrap {
            margin-top: auto;
            padding-top: 10px;
        }

        .footer {
            border-top: 1px solid #222;
            padding-top: 6px;
            font-size: 10px;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="page">
        <div class="header">
            <div class="logo-cell">
                <div class="logo">{{ strtoupper(substr($companyName ?? config('app.name'), 0, 1)) }}</div>
            </div>
            <div class="header-cell">
                <div class="company">{{ $companyName ?? config('app.name') }}</div>
                <div class="meta">Shikhar Biz Centre, Fourth Floor, Thapathali, Kathmandu, Nepal</div>
                <div class="meta">Ph.: 5346101, 5346102, 5346107, Fax: 977-1-5346103</div>
                <div class="meta">Email: Claim@shikharinsurance.com, shikharins@mos.com.np</div>
                <div class="meta">Website: www.shikharinsurance.com</div>
            </div>
        </div>

        <div class="title">SURVEYOR APPOINTMENT</div>
        <div class="subtitle">दफा ९ को उपदफा ३ मा सम्बन्धित</div>
        <div class="rule"></div>

        <div class="row">
            <div class="col">
                <div><span class="bold">Ref. No. :</span> {{ $claim->claim_no ?? $claim->id }}</div>
                <div><span class="bold">Date :</span> {{ optional($claim->created_at)->format('d/m/Y') }}</div>
                <div class="bold section">{{ $client->c_name ?? '' }}</div>
                <div>{{ $client->c_address ?? '' }}</div>
                <div><span class="bold">Contact Person :</span> {{ optional($claim->incidentDetail)->contact_person ?? $client->c_name ?? '' }}</div>
                <div><span class="bold">Contact no. :</span> {{ $client->c_phone ?? '' }}</div>
            </div>
            <div class="col right">
                <div><span class="bold">Deputation Date :</span> {{ \Carbon\Carbon::parse($assignment['deputation_date'] ?? optional($claim->deputation_date)->toDateString() ?? now())->format('d/m/Y') }}</div>
                <div><span class="bold">Deputation Time :</span> {{ $assignment['deputation_time'] ?? $claim->deputation_time ?? '-' }}</div>
            </div>
        </div>

        <div class="section">
            <div class="bold">Ref. : Survey for Preliminary/ Final of Property Insurance Loss Under Our</div>
            <table>
                <tr>
                    <td class="label">Policy No.</td>
                    <td>: {{ $claim->policy_no ?? optional($claim->policyDetail)->policy_no ?? '' }}</td>
                </tr>
                <tr>
                    <td class="label">Portfolio</td>
                    <td>: {{ $claim->portfolio_name ?? 'Property Insurance' }}</td>
                </tr>
                <tr>
                    <td class="label">Claim No.</td>
                    <td>: {{ $claim->claim_no ?? $claim->id }}</td>
                </tr>
                <tr>
                    <td class="label">Date of Loss.</td>
                    <td>: {{ optional($claim->incidentDetail)->date_of_incident ? \Carbon\Carbon::parse(optional($claim->incidentDetail)->date_of_incident)->format('d/m/Y') : '' }}</td>
                </tr>
                <tr>
                    <td class="label">Insured</td>
                    <td>: {{ $claim->insured_name ?? $client->c_name ?? '' }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            Dear Sir/Madam,
        </div>
        <div class="section justified">
            With reference to the above, we request you to carry out a survey of loss under Property Insurance.
            You are advised to conduct the survey and provide us the status report with estimated loss at the earliest,
            including your document checklist acknowledged from the insured. The contact person below may be contacted
            to carry out the survey work.
        </div>

        <div class="section">
            <div><span class="bold">Contact Person :</span> {{ optional($claim->incidentDetail)->contact_person ?? $client->c_name ?? '' }}</div>
            <div><span class="bold">Contact Number :</span> {{ optional($claim->incidentDetail)->phone_number ?? $client->c_phone ?? '' }}</div>
        </div>

        <div class="section justified">
            Kindly submit the Survey Report within 15 days as per Insurance Rules, 2049. In case you are unable to finalize
            your report within the stipulated time due to lack of documents or any other cause, please inform us accordingly
            so that we can follow up the matter with the client from our end as well.
        </div>

        <div class="section">Thank You</div>

        <div class="section" style="height:56px;"></div>

        <div class="footer-wrap">
            <div class="section">Claim Desk<br>{{ optional(auth()->user())->name ?? 'Samita Silwal' }}</div>
            <div class="section">C.C. :</div>
            <ol style="margin-top: 4px; font-size: 10px;">
                <li>{{ $companyName ?? config('app.name') }}, Shiva Arcade, Third Floor, Basantapur.</li>
                <li>{{ $client->c_name ?? '' }}, {{ $client->c_address ?? '' }}</li>
            </ol>

            <div class="footer">
                {{ $companyName ?? config('app.name') }} Ltd.<br>
                E-mail: Claim@prabhuinsurance.com, info@prabhuinsurance.com, Website: www.prabhuinsurance.com
            </div>
        </div>
    </div>
</body>

</html>