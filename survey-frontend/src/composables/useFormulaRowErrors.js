import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useElementSize } from '@vueuse/core'
import { toast } from 'vue-sonner'
import { findFormulaRowErrors } from '@/lib/formulaRowErrors'
import { policyEffectiveFormulaValues } from '@/lib/policyEffectiveDuration'

const TOAST_ID = 'formula-row-error'
// Formulas and fields load separately; wait until they settle before reporting.
const SETTLE_MS = 1200
// How long a broken row stays highlighted before only its marker remains.
const FLASH_MS = 4000

// Flags broken formula rows on the policy screen. Silent in manual calculation mode.
export function useFormulaRowErrors(props, root, sheet) {
  const found = computed(() => {
    if (props.policy?.calculation_mode === 'manual') return new Map()
    const visible = sheet.calculationGroups.value.flatMap((group) => group.fields)
    const all = findFormulaRowErrors(props.rateRows?.length ? props.rateRows : props.rows, {
      formulas: props.formulaOptions,
      values: {
        ...props.policy,
        ...policyEffectiveFormulaValues(props.policy),
        ...props.departmentSettingValues,
      },
      normalize: sheet.normalizeFormulaReferences,
    })
    return new Map(
      visible.filter((row) => all.has(row.field_key)).map((row) => [row.field_key, all.get(row.field_key)]),
    )
  })

  const rowErrors = ref(new Map())
  const { width } = useElementSize(root)
  const signature = computed(() => JSON.stringify([...found.value]))
  const flashing = ref(false)
  let timer
  let flashTimer
  let announced = ''

  function flash() {
    clearTimeout(flashTimer)
    flashing.value = true
    flashTimer = setTimeout(() => (flashing.value = false), FLASH_MS)
  }

  const scrollToRow = (key) => {
    flash()
    root.value
      ?.querySelector(`[data-row-key="${CSS.escape(String(key))}"]`)
      ?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }

  async function announce() {
    // A hidden step has no width; report once it is shown.
    if (!rowErrors.value.size || !width.value || announced === signature.value) return
    announced = signature.value
    const rows = sheet.calculationGroups.value.flatMap((group) => group.fields)
    const broken = rows.filter((row) => rowErrors.value.has(row.field_key))
    if (!broken.length) return
    const first = broken[0]
    toast.error(`Formula not working on line ${broken.map(sheet.displayNo).join(', ')}`, {
      id: TOAST_ID,
      description: `Line ${sheet.displayNo(first)} (setup row ${first.sort_order}): ${rowErrors.value.get(first.field_key)[0]}`,
      duration: 15000,
      action: { label: 'Show line', onClick: () => scrollToRow(first.field_key) },
    })
    await nextTick()
    scrollToRow(first.field_key)
  }

  function clear() {
    rowErrors.value = new Map()
    announced = ''
    toast.dismiss(TOAST_ID)
  }

  watch(
    signature,
    () => {
      clearTimeout(timer)
      if (!found.value.size) {
        if (rowErrors.value.size) clear()
        return
      }
      timer = setTimeout(async () => {
        rowErrors.value = found.value
        await nextTick()
        announce()
      }, SETTLE_MS)
    },
    { immediate: true },
  )
  watch(width, announce)
  onBeforeUnmount(() => {
    clearTimeout(timer)
    clearTimeout(flashTimer)
    if (rowErrors.value.size) clear()
  })

  return { rowErrors, flashing }
}
