import { computed } from 'vue'
import { validateFormula } from '@/lib/formulaValidator'

// fieldOptions / formulaOptions: refs or getters returning arrays. maxRow: optional getter.
export function useFormulaValidation({ fieldOptions, formulaOptions, maxRow }) {
  const fieldKeys = computed(() => new Set((fieldOptions() || []).map((o) => o.value)))
  const formulaKeys = computed(
    () =>
      new Set(
        (formulaOptions() || [])
          .flatMap((f) => [f.value, f.field_key, f.token_key])
          .filter(Boolean),
      ),
  )
  const issuesFor = (expression) =>
    validateFormula(expression, {
      fieldKeys: fieldKeys.value,
      formulaKeys: formulaKeys.value,
      maxRow: maxRow?.(),
    })
  return { issuesFor }
}
