<!doctype html>
<html>
<head><meta charset="utf-8"><style>
body{font-family:Arial,sans-serif;font-size:12px;color:#111;margin:0} .top{display:flex;justify-content:space-between;margin-bottom:35px}
.intro{margin-bottom:28px}.row{display:flex;margin:0 0 15px}.label{width:180px}.value{flex:1}
.thanks{margin-top:38px}.signature{margin-top:45px}
</style></head>
<body>
  <div class="top"><span>Ref No.: {{ $offer['refNo'] }}</span><span>{{ $offer['date'] }}</span></div>
  <div class="intro"><strong>{{ $offer['companyName'] }}</strong><br>{{ $offer['companyAddress'] }}</div>
  <div class="intro">Dear Sir,<br>We are pleased to offer Period Extension facultative Re-Insurance as below.</div>
  <div class="row"><span class="label">Insured</span><span class="value">{{ $offer['insured'] }}</span></div>
  <div class="row"><span class="label">Policy From</span><span class="value">{{ $offer['periodFrom'] }}</span></div>
  <div class="row"><span class="label">Policy To</span><span class="value">{{ $offer['periodTo'] }}</span></div>
  <div class="row"><span class="label">Total Premium</span><span class="value">NRs. {{ number_format((float) $offer['totalPremium'], 2) }}</span></div>
  <div class="row"><span class="label">Personal Accident</span><span class="value">NRs. {{ number_format((float) $offer['personalAccident'], 2) }}</span></div>
  <div class="row"><span class="label">RSD/MD/ST</span><span class="value">NRs. {{ number_format((float) $offer['rsdMdSt'], 2) }}</span></div>
  <div class="row"><span class="label">Third Party</span><span class="value">NRs. {{ number_format((float) $offer['thirdParty'], 2) }}</span></div>
  <div class="row"><span class="label">Risk Covered</span><span class="value">{{ $offer['riskCovered'] }}</span></div>
  <div class="row"><span class="label">Sum Insured</span><span class="value">NRs. {{ number_format((float) $offer['sumInsured'], 2) }}</span></div>
  <div class="row"><span class="label">Our Retention</span><span class="value">NRs. {{ number_format((float) $offer['retention'], 2) }}</span></div>
  <div class="row"><span class="label">Facultative Offered</span><span class="value">NRs. {{ number_format((float) $offer['facultativeOffered'], 2) }}</span></div>
  <div class="row"><span class="label">Gross Premium</span><span class="value">NRs. {{ number_format((float) $offer['premium'], 2) }}</span></div>
  <div class="row"><span class="label">Period</span><span class="value">{{ $offer['periodFrom'] }} to {{ $offer['periodTo'] }}</span></div>
  <div class="row"><span class="label">Rate</span><span class="value">@ {{ $offer['rate'] }}%</span></div>
  <div class="row"><span class="label">RI Commission</span><span class="value">{{ $offer['rate'] }}% including all Service Charges</span></div>
  <div class="thanks">Thanking You</div>
  <div class="signature">
    @if($offer['senderName']){{ $offer['senderName'] }}<br>@endif
    @if($offer['senderRole']){{ $offer['senderRole'] }}<br>@endif
    Reinsurance Department
  </div>
</body>
</html>
