<template>
  <div id="scroll-container" class="flex-1 overflow-y-auto p-6 md:p-8">
    <div id="claim-note-content"
      class="max-w-4xl mx-auto bg-white shadow-xl border border-gray-300 rounded-xl overflow-hidden print:shadow-none">
      <div
        style="padding:24px 32px 16px; border-bottom:1px solid #d1d5db; display:flex; gap:24px; align-items:flex-start;">
        <div style="display:flex; align-items:center; gap:16px;">
          <div
            style="width:60px; height:60px; background:#f3f4f6; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:32px; font-weight:700; color:black;">
            S</div>
          <div>
            <p style="font-size:20px; font-weight:700; color:black; white-space:nowrap; margin:0;">{{ claimData?.insurer
            }}</p>
            <p style="font-size:12px; color:black; margin:2px 0 0;">इन्स्योरेन्स कम्पनी लि.</p>
            <p style="font-size:11px; color:black; margin:1px 0 0;">Nepal Insurance Authority Licensed</p>
          </div>
        </div>
        <div style="flex:1; text-align:right;">
          <h1 style="font-size:20px; font-weight:700; color:black; margin:0;">Loss Assessment of Motor</h1>
          <p style="font-size:15px; font-weight:500; color:black; margin:4px 0 0;">Claim No.: <span
              style="font-family:monospace;">{{ claimData?.claim_details?.claim_number }}</span></p>
        </div>
      </div>
      <div style="padding:16px 32px; border-bottom:1px solid #e5e7eb;">
        <table style="width:100%; border-collapse:collapse; font-size:12.5px; line-height:1.6; color:black;">
          <colgroup>
            <col style="width:155px;">
            <col>
            <col style="width:120px;">
            <col>
          </colgroup>
          <tbody>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Insured</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                claimData?.insured_details?.name }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Policy No</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                claimData?.policy_details?.policy_no }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Receipt No / Date</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">1004 - 06/12/2024 (21/08/2081 BS)
                static
              </td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Sum Insured</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">NPR {{
                formatAmount(claimData?.policy_details?.sum_insured) }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Period of Insurance</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                formatDateRange(claimData?.policy_details?.period_from, claimData?.policy_details?.period_to) }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Date of Loss</td>
              <td style="vertical-align:top; padding:2px 20px 2px 0; color:black;">{{
                formatDate(claimData?.claim_details?.date_of_loss) }}</td>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Inform Date</td>
              <td style="vertical-align:top; padding:2px 0; color:black;">{{
                formatDate(claimData?.claim_details?.inform_date) }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Intimation Date</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                formatDate(claimData?.claim_details?.intimation_date) }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Place of Loss</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                claimData?.claim_details?.place_of_loss }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Description</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                claimData?.claim_details?.executive_summary }}</td>

            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Cause of Loss</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{
                claimData?.claim_details?.cause_of_loss }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Policy Covered</td>
              <td style="vertical-align:top; padding:2px 20px 2px 0; color:black;">{{
                claimData?.vehicle_details?.tp?.[0]?.vehicle_number }}</td>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Risk Covered</td>
              <td style="vertical-align:top; padding:2px 0; color:black;">{{ claimData?.policy_details?.type_of_policy
                }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                CC/HP</td>
              <td style="vertical-align:top; padding:2px 20px 2px 0; color:black;">{{
                claimData?.vehicle_details?.od_tp?.[0]?.no_of_cylinder }}/{{
                  claimData?.vehicle_details?.od_tp?.[0]?.horsepower }}</td>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Model</td>
              <td style="vertical-align:top; padding:2px 0; color:black;">{{
                claimData?.vehicle_details?.tp?.[0]?.make_model || 'Mahindra Bolero SLX MD1 2WD' }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Loss Type</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">{{ claimData?.damage_type ||
                'Accident' }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Place of Surveyor</td>
              <td style="vertical-align:top; padding:2px 20px 2px 0; color:black; white-space:nowrap;">{{
                claimData?.survey_details?.surveyor_name || '227, Branch Incharge' }}</td>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Received Date</td>
              <td style="vertical-align:top; padding:2px 0; color:black; white-space:nowrap;">{{
                formatDate(claimData?.survey_details?.date_of_survey) || '02/04/2026' }}</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Report No / Date</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">N/A</td>
            </tr>
            <tr>
              <td style="font-weight:700; vertical-align:top; padding:2px 10px 2px 0; white-space:nowrap; color:black;">
                Estimate Amount</td>
              <td style="vertical-align:top; padding:2px 0; color:black;" colspan="3">NPR {{
                formatAmount(claimData?.estimated_loss) || '450,000.00' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-for="section in claimData?.loss_assessment?.sections || []" :key="section.key" class="px-8 py-4">
        <h3 style="text-transform:uppercase; font-weight:600; color:black; margin-bottom:12px; font-size:13px;">Summary
          of the Loss Assessment (in NRs) ({{ section.label }})</h3>
        <table class="w-full border border-gray-300" style="font-size:12px; border-collapse:collapse;">
          <thead class="bg-gray-100">
            <tr>
              <th class="border border-gray-300 px-4 py-2 text-left font-semibold" style="color:black;">Particulars</th>
              <th class="border border-gray-300 px-4 py-2 text-right font-semibold" style="color:black;">Amount (Rs.)
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in section.rows" :key="row.particulars + row.amount">
              <td class="px-4 py-1.5 border border-gray-300" style="color:black;">{{ row.particulars }}</td>
              <td class="px-4 py-1.5 text-right border border-gray-300" style="color:black;">{{ formatAmount(row.amount)
                }}</td>
            </tr>
            <tr class="bg-gray-50">
              <td class="px-4 py-1.5 border border-gray-300 font-semibold" style="color:black;">Sub Total</td>
              <td class="px-4 py-1.5 text-right border border-gray-300 font-semibold" style="color:black;">{{
                formatAmount(section.subtotal) }}</td>
            </tr>
            <tr>
              <td class="px-4 py-1.5 border border-gray-300" style="color:black;">Less: Excess as per policy</td>
              <td class="px-4 py-1.5 text-right border border-gray-300" style="color:black;">-{{
                formatAmount(section.excess) }}</td>
            </tr>
            <tr class="bg-gray-50">
              <td class="px-4 py-2 border border-gray-300 font-bold" style="color:black;">Amount Payable To Insured
              </td>
              <td class="px-4 py-2 text-right border border-gray-300 font-bold" style="color:black;">{{
                formatAmount(section.payable) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="groupedMedicalData.length > 0" class="px-8 py-4">
        <h3 style="text-transform:uppercase; font-weight:600; color:black; margin-bottom:12px; font-size:13px;">
          Medical Data</h3>
        <div v-for="patientGroup in groupedMedicalData" :key="patientGroup.key"
          style="border:1px solid #d1d5db; margin-bottom:14px;">
          <div
            style="display:flex; justify-content:space-between; gap:16px; padding:8px 10px; background:#f9fafb; border-bottom:1px solid #d1d5db; font-size:12px; color:black;">
            <div style="display:flex; gap:18px; flex-wrap:wrap;">
              <div><strong>Hospital Name:</strong> {{ patientGroup.hospital_name || '-' }}</div>
              <div><strong>Patient Name:</strong> {{ patientGroup.patient_name || '-' }}</div>
            </div>
            <div style="white-space:nowrap;"><strong>Grand Total:</strong> {{ formatAmount(patientGroup.grandTotal) }}
            </div>
          </div>
          <table style="width:100%; border-collapse:collapse; font-size:12px; color:black;">
            <thead style="background:#f3f4f6;">
              <tr>
                <th style="border:1px solid #d1d5db; padding:7px 8px; text-align:left; font-weight:600;">Sub Loss Type
                </th>
                <th style="border:1px solid #d1d5db; padding:7px 8px; text-align:left; font-weight:600;">Main Loss</th>
                <th style="border:1px solid #d1d5db; padding:7px 8px; text-align:right; font-weight:600;">Amount (Rs.)
                </th>
              </tr>
            </thead>
            <tbody>
              <template v-for="group in patientGroup.headings" :key="group.heading">
                <tr v-for="(item, index) in group.items" :key="group.heading + item.main + index">
                  <td v-if="index === 0" :rowspan="group.items.length || 1"
                    style="border:1px solid #d1d5db; padding:6px 8px; vertical-align:top; font-weight:600;">
                    {{ group.heading }}
                  </td>
                  <td style="border:1px solid #d1d5db; padding:6px 8px;">{{ item.main }}</td>
                  <td style="border:1px solid #d1d5db; padding:6px 8px; text-align:right;">{{
                    item.amount ? formatAmount(item.amount) : '-' }}</td>
                </tr>
                <tr style="background:#f9fafb;">
                  <td colspan="2" style="border:1px solid #d1d5db; padding:6px 8px; font-weight:600;">{{
                    group.heading }} Total</td>
                  <td style="border:1px solid #d1d5db; padding:6px 8px; text-align:right; font-weight:600;">{{
                    formatAmount(group.total || 0) }}</td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
      <div class="px-8 pb-4">
        <h3 style="text-transform:uppercase; font-weight:600; color:black; margin-bottom:10px; font-size:13px;">
          Conclusion</h3>
        <div
          style="background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px; padding:14px; font-size:12px; line-height:1.6; color:black;">
          {{ claimData?.survey_details?.findings }}</div>
      </div>
      <div style="display:grid; grid-template-columns:repeat(4,1fr); border-top:1px solid #d1d5db;">

        <!-- Prepared By -->
        <div style="padding:16px 20px; border-right:1px solid #d1d5db;">
          <p style="color:black; font-size:11px; margin:0 0 16px;">Prepared By</p>
          <p style="font-weight:600; color:black; font-size:11px; margin:0;">
            {{ claimNote.associated_users?.prepared_by?.name ?? 'N/A' }}
          </p>
          <p style="color:black; font-size:10px; margin:4px 0 0;">
            {{ claimNote.associated_users?.prepared_by?.date ?? '' }}
          </p>
        </div>

        <!-- Checked By -->
        <div style="padding:16px 20px; border-right:1px solid #d1d5db;">
          <p style="color:black; font-size:11px; margin:0 0 16px;">Checked By</p>
          <img v-if="claimNote.associated_users?.checked_by?.digital_signature"
            :src="claimNote.associated_users.checked_by.digital_signature" alt="Signature"
            style="height:36px; width:auto; opacity:0.9;" />
          <p style="font-weight:600; color:black; font-size:11px; margin:4px 0 0;">
            {{ claimNote.associated_users?.checked_by?.name ?? 'N/A' }}
          </p>
        </div>

        <!-- Recommended By -->
        <div style="padding:16px 20px; border-right:1px solid #d1d5db;">
          <p style="color:black; font-size:11px; margin:0 0 16px;">Recommended By</p>
          <img v-if="claimNote.associated_users?.recommended_by?.digital_signature"
            :src="claimNote.associated_users.recommended_by.digital_signature" alt="Signature"
            style="height:36px; width:auto; opacity:0.9;" />
          <p style="font-weight:600; color:black; font-size:11px; margin:4px 0 0;">
            {{ claimNote.associated_users?.recommended_by?.name ?? 'N/A' }}
          </p>
        </div>

        <!-- Approved By -->
        <div style="padding:16px 20px;">
          <p style="color:black; font-size:11px; margin:0 0 16px;">Approved By</p>
          <img v-if="claimNote.associated_users?.approved_by?.digital_signature"
            :src="claimNote.associated_users.approved_by.digital_signature" alt="Signature"
            style="height:36px; width:auto; opacity:0.9;" />
          <p style="font-weight:600; color:black; font-size:11px; margin:4px 0 0;">
            {{ claimNote.associated_users?.approved_by?.name ?? 'N/A' }}
          </p>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, onMounted } from 'vue'
import { snapdom } from '@zumer/snapdom'
import api from '@/lib/axios'

const props = defineProps({
  claimNumber: { type: String, default: 'CLM-000035' },
  claimId: { type: [String, Number], default: null }
})

const isExporting = ref(false)
const claimData = ref(null)
const medicalRecords = ref([])
const medicalSubLossTypes = ref([])
const claimNote = computed(() => claimData.value ?? {})

const formatDate = (dateStr) => {
  if (!dateStr) return null
  const d = new Date(dateStr)
  return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`
}

const formatDateRange = (from, to) => {
  if (!from || !to) return null
  return `${formatDate(from)} - ${formatDate(to)}`
}

const formatAmount = (val) => {
  if (val === null || val === undefined || val === '') return null
  return Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const normalizeMedicalText = (value) => String(value || '')
  .toLowerCase()
  .replace(/&/g, 'and')
  .replace(/_/g, ' ')
  .replace(/\s+/g, ' ')
  .trim()

const breakdownHeadings = computed(() => {
  return (medicalSubLossTypes.value || [])
    .filter(s => String(s.name || '').startsWith('medical_heading_'))
    .sort((a, b) => {
      const numA = parseInt(a.name.split('_').pop() || '0')
      const numB = parseInt(b.name.split('_').pop() || '0')
      return numA - numB
    })
    .map(s => s.display_name || s.name)
})

const parseBreakdown = (bd) => {
  if (!bd) return null
  if (typeof bd === 'object') return bd
  try {
    return JSON.parse(bd)
  } catch {
    return null
  }
}

const groupedMedicalData = computed(() => {
  const patientMap = new Map()
  const idxOf = (h) => {
    const i = breakdownHeadings.value.findIndex(b => normalizeMedicalText(b) === normalizeMedicalText(h))
    return i >= 0 ? i + 1 : 999
  }

  medicalRecords.value.forEach(r => {
    const hName = r.hospital_name || 'N/A'
    const pName = r.patient_name || 'N/A'
    const pKey = `${hName}|${pName}`

    if (!patientMap.has(pKey)) {
      patientMap.set(pKey, {
        hospital_name: hName,
        patient_name: pName,
        headings: new Map(),
        key: pKey
      })
    }

    const pGroup = patientMap.get(pKey)
    const heading = r.sub_loss_type?.display_name || r.sub_loss_type?.name || null
    if (heading) {
      if (!pGroup.headings.has(heading)) {
        pGroup.headings.set(heading, { heading, index: idxOf(heading), items: [], total: 0 })
      }
      const hGroup = pGroup.headings.get(heading)
      const main = r.main_loss?.display_name || r.main_loss?.name || r.main_loss || '-'
      const amount = (r.amount !== undefined && r.amount !== null) ? Number(r.amount) : null
      hGroup.items.push({ main, amount })
      hGroup.total += (amount || 0)
    }

    const parsed = parseBreakdown(r.breakdown)
    if (parsed) {
      Object.entries(parsed).forEach(([h, amt]) => {
        if (!pGroup.headings.has(h)) {
          pGroup.headings.set(h, { heading: h, index: idxOf(h), items: [], total: Number(amt || 0) })
        }
      })
    }
  })

  return Array.from(patientMap.values()).map(pg => {
    const headingsArray = Array.from(pg.headings.values()).sort((a, b) => a.index - b.index)
    const grandTotal = headingsArray.reduce((acc, curr) => acc + (curr.total || 0), 0)
    return {
      ...pg,
      headings: headingsArray,
      grandTotal
    }
  })
})

onMounted(async () => {
  if (!props.claimId) {
    console.error('Failed to fetch claim data: Claim ID is missing')
    return
  }

  try {
    const res = await api.get(`/api/claim-note-document/${props.claimId}`)
    if (res.data.success) claimData.value = res.data.data
  } catch (e) {
    console.error('Failed to fetch claim data:', e)
  }

  try {
    const [medicalRes, medicalSubRes] = await Promise.all([
      api.get(`/api/medical-data/${props.claimId}`),
      api.get('/api/medical-sub-loss-types')
    ])
    medicalRecords.value = medicalRes.data || []
    medicalSubLossTypes.value = medicalSubRes.data || []
  } catch (e) {
    console.error('Failed to fetch medical data:', e)
  }
})

const exportToPDF = async () => {
  if (isExporting.value) return
  isExporting.value = true
  try {
    const element = document.getElementById('claim-note-content')
    const scrollContainer = document.getElementById('scroll-container')
    if (!element) throw new Error('Element not found')
    const savedEl = element.style.cssText
    const savedScroll = scrollContainer?.style.cssText || ''
    element.style.cssText = 'width:794px !important; max-width:794px !important; border-radius:0 !important; box-shadow:none !important; border:none !important; margin:0 !important;'
    if (scrollContainer) {
      scrollContainer.style.overflow = 'visible'
      scrollContainer.style.height = 'auto'
    }
    await new Promise(r => requestAnimationFrame(r))
    await new Promise(r => requestAnimationFrame(r))
    const snap = await snapdom(element, { scale: 2, backgroundColor: '#ffffff' })
    const canvas = await snap.toCanvas()
    element.style.cssText = savedEl
    if (scrollContainer) scrollContainer.style.cssText = savedScroll
    const { default: jsPDF } = await import('jspdf')
    const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4', compress: true })
    const imgData = canvas.toDataURL('image/jpeg', 0.95)
    const mL = 12.7, mT = 6.35, mR = 6.35, mB = 6.35
    const printW = 210 - mL - mR
    const printH = 297 - mT - mB
    const imgH = (canvas.height * printW) / canvas.width

    if (imgH <= printH) {
      pdf.addImage(imgData, 'JPEG', mL, mT, printW, imgH)
    } else {
      const pageCanvas = document.createElement('canvas')
      const pageCtx = pageCanvas.getContext('2d')
      const pageCanvasHeight = Math.floor((printH * canvas.width) / printW)
      pageCanvas.width = canvas.width

      let sourceY = 0
      let pageIndex = 0

      while (sourceY < canvas.height) {
        const sliceHeight = Math.min(pageCanvasHeight, canvas.height - sourceY)
        pageCanvas.height = sliceHeight
        pageCtx.clearRect(0, 0, pageCanvas.width, pageCanvas.height)
        pageCtx.drawImage(canvas, 0, sourceY, canvas.width, sliceHeight, 0, 0, canvas.width, sliceHeight)

        if (pageIndex > 0) pdf.addPage()

        const pageImgData = pageCanvas.toDataURL('image/jpeg', 0.95)
        const pageImgH = (sliceHeight * printW) / canvas.width
        pdf.addImage(pageImgData, 'JPEG', mL, mT, printW, pageImgH)

        sourceY += sliceHeight
        pageIndex += 1
      }
    }
    pdf.save(`${claimData.value?.claim_details?.claim_number || props.claimNumber}-Motor-Loss-Assessment.pdf`)
  } catch (err) {
    console.error('PDF Export Error:', err)
    alert('Failed to export PDF')
  } finally {
    isExporting.value = false
  }
}

defineExpose({ exportToPDF, isExporting })
</script>
