@php
    use App\Support\NepaliDate;
    $c = $n['company']; $p = $n['premium'];
    $num = fn ($v) => $np ? NepaliDate::digits(number_format((float) $v, 2)) : number_format((float) $v, 2);
    $date = fn ($d) => $np ? NepaliDate::digits(\Carbon\Carbon::parse($d)->format('d/m/Y')) : \Carbon\Carbon::parse($d)->format('d/m/Y');
    $txt = fn ($v) => $np ? NepaliDate::digits((string) $v) : (string) $v;
    $companyName = $np ? $c['name_np'] : $c['name'];
    $companyAddress = $np ? $c['address_np'] : $c['address'];
    $bank = $np ? ($n['bank']['name_np'] ?: $n['bank']['name']) : $n['bank']['name'];
    $insured = $np ? $n['insured']['name_np'] : $n['insured']['name'];
    $address = $np ? $n['insured']['address_np'] : $n['insured']['address'];
    $expiry = $date($n['expiry_date']);
@endphp
<!doctype html>
<html lang="{{ $np ? 'ne' : 'en' }}">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: {{ $np ? "'Noto Sans Devanagari','Mukta','Mangal',sans-serif" : "'Segoe UI',Arial,sans-serif" }}; font-size: 12px; color: #111; }
    .page { width: 210mm; min-height: 297mm; padding: 10mm 12mm; background: #fff; }
    .head { display: flex; gap: 14px; align-items: flex-start; }
    .logo { width: 64px; height: 64px; object-fit: contain; }
    .head h1 { margin: 0; font-size: 22px; }
    .head p { margin: 2px 0; font-weight: 600; font-size: 12px; }
    h2 { text-align: center; font-size: 17px; margin: 14px 0 12px; text-decoration: {{ $np ? 'none' : 'underline' }}; }
    .row { display: flex; justify-content: space-between; gap: 12px; }
    .box { border: 1px solid #111; width: 260px; font-weight: 700; }
    .box div { padding: 2px 4px; border-bottom: 1px solid #111; } .box div:last-child { border-bottom: 0; }
    .meta { margin: 14px 0; } .meta td { padding: 3px 8px 3px 0; vertical-align: top; } .meta .k { font-weight: 700; }
    table.amt { border-collapse: collapse; margin: 6px 0; } table.amt td { padding: 2px 0; }
    table.amt td.v { text-align: right; padding-left: 80px; min-width: 190px; } .rule { border-top: 2px solid #999; }
    .note { border: 1px solid #111; padding: 4px 6px; margin-top: 14px; width: 70%; }
    hr { border: 0; border-top: 2px solid #bbb; margin: 18px 0; }
    .sig { margin-top: 36px; width: 180px; border-top: 1px solid #999; padding-top: 2px; }
    .foot { display: flex; justify-content: space-between; margin-top: 34px; font-weight: 700; }
</style>
</head>
<body><div class="page">
<div class="head">
    @if($c['logo'])<img class="logo" src="{{ $c['logo'] }}" alt="">@endif
    <div>
        <h1>{{ $companyName }}</h1>
        <p>{{ $np ? 'केन्द्रीय कार्यालय' : 'Head Office' }}: {{ $companyAddress }}</p>
        <p>{{ $np ? 'फोन न' : 'Tel' }}: {{ $txt($c['phone']) }}, {{ $np ? 'फ्याक्स न.' : 'Fax no.' }}: {{ $txt($c['fax']) }} Email: {{ $c['email'] }}</p>
    </div>
</div>

<h2>{{ $np ? 'नवीकरण सूचना' : 'Renewal Notice' }}</h2>

<div class="row">
    <div>
        @if($bank)
            {{ $np ? 'श्री' : 'To M/s' }} {{ $bank }},@if($n['bank']['branch']) {{ $n['bank']['branch'] }},@endif<br>
            {{ $np ? 'ऋणी श्री' : 'A/c M/s' }} {{ $insured }},<br>
        @else
            {{ $np ? 'श्री' : 'To M/s' }} {{ $insured }},<br>
        @endif
        {{ $address }}<br>
        {{ $np ? 'फोन नं' : 'Phone No' }}: {{ $txt($n['insured']['phone']) }}
    </div>
    <div class="box">
        <div>{{ $np ? 'जारी स्थान' : 'Issue Place' }} : {{ $np ? 'केन्द्रीय कार्यालय' : 'Head Office' }}</div>
        <div>{{ $np ? 'जारी मिति' : 'Issue Date' }} : {{ $np ? NepaliDate::digits(NepaliDate::format($n['issue_date']) ?? '') : $date($n['issue_date']) }}</div>
        <div>{{ $np ? 'अभिकर्ता' : 'Agent' }} : {{ $txt($n['agent']) }}</div>
    </div>
</div>

<table class="meta" style="width:100%">
    <tr>
        <td class="k">{{ $np ? 'बीमालेख नं' : 'Policy No' }}:</td><td>{{ $n['policy_number'] }}</td>
        <td class="k">{{ $np ? 'बीमाँक रु' : 'Sum Insured Rs' }} :</td><td><b>{{ $num($n['sum_insured']) }}</b></td>
    </tr>
    <tr>
        @if($np)
            <td class="k">{{ $n['is_motor'] ? 'गाडी नं:' : 'बीमाको किसिम:' }}</td><td>{{ $n['is_motor'] ? $n['vehicle_no'] : $n['class'] }}</td>
        @else
            <td class="k">Class Name:</td><td><b>{{ $n['class'] }}</b></td>
        @endif
        <td class="k">{{ $np ? 'बीमा अवधि समाप्त मिति' : 'Expiring On' }} :</td>
        <td><b>{{ $np ? NepaliDate::digits(NepaliDate::format($n['expiry_date']) ?? $expiry) : $expiry }}</b></td>
    </tr>
</table>

@if($np)
<p>उपरोक्त बीमालेख मिति {{ NepaliDate::digits(NepaliDate::format($n['expiry_date']) ?? $expiry) }} को मध्यरातमा समाप्त हुने व्यहोरा जानकारी गराउदै बीमालेख नवीकरणको लागि यथाशिघ्र आदेशका साथै सो बापत लाग्ने बीमाशुल्क रु {{ $num($p['grand_total']) }} समेत पठाई सहयोग गरिदिनु हुन अनुरोध गर्दछौ ।
@if($n['is_motor']) गत बीमा अवधिको अन्तिम दिनमा अनुमानित बजार मुल्य कायम गरि आफ्नो गाडिको पुनः मूल्याकंन गर्दा यहाँको बढी हित हुनेछ । यदि यहाँले आफ्नो सवारीको बीमा मूल्य कम/बढी गर्न चाहनु भएमा तल निर्धारित बीमाशुल्क मोटर टयारिफ अनुसार कायम गरिनेछ ।@endif</p>
@else
<p>Dear Sirs/Madam,</p>
<p>We would remind you that the above Policy falls due for renewal on the date mentioned above.</p>
<p>We look forward to receiving your instruction for the renewal of the policy together with your remittance of the premium before the expiring date.</p>
@endif

<b>{{ $np ? 'बीमाशुल्क विवरण' : 'Particulars Of the Policy' }}</b>
<table class="amt">
    @foreach($p['lines'] as $label => $amount)
        <tr><td>{{ $label !== '' ? $label : ($np ? 'बीमाशुल्क' : 'Premium Amount') }}</td><td class="v">{{ $num($amount) }}</td></tr>
    @endforeach
    @if($np)
        <tr><td><b>थप :</b></td><td></td></tr>
        <tr><td>हुलदंगा, आतंक ,देधषपूर्ण कार्य</td><td class="v">{{ $num($p['pool']) }}</td></tr>
    @else
        <tr><td>Pool Amount:</td><td class="v">{{ $num($p['pool']) }}</td></tr>
    @endif
    @if($n['is_agriculture'])
        <tr><td>{{ $np ? 'सरकारी अनुदान प्रतिशत : ' : '' }}{{ $num($p['subsidy_percent']) }} % {{ $np ? '' : 'Government Subsidy' }}</td><td class="v">{{ $num($p['subsidy']) }}</td></tr>
    @endif
    <tr><td colspan="2" class="rule"></td></tr>
    <tr><td>{{ $np ? 'कर योग्य रकम' : 'Total' }}</td><td class="v">{{ $num($p['total']) }}</td></tr>
    <tr><td>{{ $np ? $txt(rtrim(rtrim(number_format($p['vat_rate'], 2), '0'), '.')) . ' % मू.अ.कर' : 'Vat Amount' }}</td><td class="v">{{ $num($p['vat']) }}</td></tr>
    <tr><td>{{ $np ? 'टिकट दस्तुर' : 'Stamp Duty' }}</td><td class="v">{{ $num($p['stamp']) }}</td></tr>
    <tr><td><b>{{ $np ? 'जम्मा' : 'Grand Total' }}</b></td><td class="v"><b>{{ $num($p['grand_total']) }}</b></td></tr>
    <tr><td colspan="2" class="rule"></td></tr>
</table>

@if($np)
    @if($n['is_motor'])<p style="margin:4px 0">नोट : बीमालेख नवीकरण गर्दा सवारी दर्ता किताबको प्रतिलिपि अनिवार्य रुपमा पेश गर्नु पर्ने छ ।</p>@endif
    <div class="note"><b>द्रस्तब्य :</b><br>कुनै पनि बीमितले आवश्यक बीमाशुल्क भुक्तानी नगरेसम्म बीमकले बीमा दायित्व बहन गर्न सक्दैन। तसर्थ माथि उल्लेखित बीमशुल्क सहित आफ्नो नबिकरण आदेश म्याद समाप्त हुनु अगावै यथाशक्य चाडो पठाउन हुन अनुरोध छ ।</div>
    <p style="margin-top:12px">भवदीय<br><br>निमित्त : {{ $companyName }}</p>
@else
    <p style="margin-top:14px">Yours faithfully,</p>
    <p>For : <b>{{ $companyName }}</b></p>
    <div class="sig">Authorised Signature</div>
@endif

<hr>

@if($np)
    <div class="row"><b>श्री {{ $companyName }}<br>केन्द्रीय कार्यालय</b><b>विषय : नबिकरण गरिदिने बारे</b><b>अभिकर्ता :{{ $txt($n['agent']) }}<br>Policy No: {{ $n['policy_number'] }}</b></div>
    <p>महोदय<br>त्यस कम्पनिबाट जारी भएको बीमालेख को नवीकरण सूचना अनुसार मिति {{ NepaliDate::digits(NepaliDate::format($n['expiry_date']) ?? $expiry) }} मा समाप्त हुने भएकोले सोका पुनः एक (१) बर्षको लागि नवीकरण गरि दिनु हुन हार्दिक अनुरोध गर्दछु/गर्दछौ</p>
    <div class="foot"><span>बीमितको नाम : श्री {{ $bank ? $bank . ($n['bank']['branch'] ? ', ' . $n['bank']['branch'] : '') . ', ऋणी श्री ' : '' }}{{ $insured }}</span><span>आधिकारिक दस्तखत</span></div>
@else
    <div class="row"><b>M/s {{ $companyName }}<br>Head Office</b><b>Agent : {{ $n['agent'] }}</b></div>
    <p style="text-align:center"><b>Subject : Renewal Of the Policy</b></p>
    <p>According to the renewal notice, the policy no:- {{ $n['policy_number'] }} is being expired on the date {{ $expiry }}. Therefore, I/We would like to renew the policy for the further period of 1 (one) year.</p>
    <div class="foot"><span>Organization<br>Stamp</span><span>Insured Name : M/s {{ $bank ? $bank . ' A/c M/s ' : '' }}{{ $insured }}</span><span>Insured's<br>Signature</span></div>
@endif
</div></body></html>
