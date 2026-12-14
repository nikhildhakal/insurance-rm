const formatNumber = (num) => {
    return new Intl.NumberFormat('en-IN').format(num)
}

const sumAssessed = (items) =>
    items.reduce((total, item) => {
        const val = item.assessed_amount ?? item.assessedAmount ?? 0
        return total + (parseFloat(val) || 0)
    }, 0)

export const getAssessmentTableRows = (damageType, metallicItems, rubberItems, glassItems, serviceItems, otherItems) => {
    if (metallicItems.length == 0 && rubberItems.length == 0 && glassItems.length == 0 && serviceItems.length == 0 && otherItems.length == 0) {
        return [];
    }

    const headers = [
        { text: 'S.N.', bg: 'lightgray', class: 'font-semibold' },
        { text: 'Item Heading', bg: 'lightgray', class: 'font-semibold' },
        { text: 'Assessed Amount', bg: 'lightgray', class: 'font-semibold' }
    ]

    // Pair each group with its heading — only include if group has items
    const categories = [
        { heading: `Rubber, Tire, Tube, Lights, Battery and Other Allied Items (${damageType})`, items: rubberItems },
        { heading: `Metallic Items, Plastic and Allied (${damageType})`, items: metallicItems },
        { heading: `Glass Item, Airbag - including sensor (${damageType})`, items: glassItems },
        { heading: `Services (${damageType})`, items: serviceItems },
        { heading: `Others (${damageType})`, items: otherItems }
    ].filter(c => c.items.length > 0)

    const rows = categories.map((category, index) => ({
        cells: [
            { text: index + 1 },
            { text: category.heading },
            { text: formatNumber(sumAssessed(category.items)) }
        ]
    }))

    // Total row
    const grandTotal = categories.reduce((total, c) => total + sumAssessed(c.items), 0)
    rows.push({
        cells: [
            { text: `Sub-Total (${damageType})`, class: 'font-semibold', colspan: 2 },
            { text: formatNumber(grandTotal), class: 'font-semibold' }
        ]
    })

    return { headers, rows }
}
