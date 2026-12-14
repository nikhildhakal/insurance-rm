export const sortOptions = (select) => {
  const options = Array.from(select.options)
  const firstOption = options.find((option) => option.disabled || option.value === '')
  const sortableOptions = options.filter((option) => option !== firstOption)

  const sortedOptions = [...sortableOptions].sort((a, b) =>
    a.text.localeCompare(b.text, undefined, { numeric: true, sensitivity: 'base' }),
  )

  const sorted = firstOption ? [firstOption, ...sortedOptions] : sortedOptions
  if (options.every((option, index) => option === sorted[index])) return

  // Moving options can drop the selection (the browser then shows the last option), so restore it.
  const selected = options.filter((option) => option.selected)
  select.replaceChildren(...sorted)
  selected.forEach((option) => {
    option.selected = true
  })
}

export default {
  mounted: sortOptions,
  updated: sortOptions,
}
