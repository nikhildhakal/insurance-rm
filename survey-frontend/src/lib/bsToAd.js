import NepaliDate from 'nepali-date-converter'

function bsParts(input) {
    const [year, month, day] = String(input || '').split('-').map(Number)
    if (!year || !month || !day) return null
    const date = new NepaliDate(year, month - 1, day)
    const symbols = Object.getOwnPropertySymbols(date)
    const get = name => {
        const symbol = symbols.find(s => s.description === name)
        return symbol ? date[symbol] : null
    }
    return { year: get('Year'), month: get('MonthIndex'), day: get('Date') }
}

export function bsToAd(bsString) {
    if (!bsString || !/^\d{4}-\d{1,2}-\d{1,2}$/.test(bsString)) return null
    const [y, m, d] = bsString.split('-').map(Number)
    try {
        const nd = new NepaliDate(y, m - 1, d)
        const ad = nd.toJsDate()
        const pad = n => String(n).padStart(2, '0')
        return `${ad.getFullYear()}-${pad(ad.getMonth() + 1)}-${pad(ad.getDate())}`
    } catch {
        return null
    }
}

export function bsAgeInYears(bsString, currentDate = new Date()) {
    const birth = bsParts(bsString)
    if (!birth) return 0
    const now = bsParts(formatBs(currentDate))
    if (!now) return 0
    const hasHadBirthday = now.month > birth.month || (now.month === birth.month && now.day >= birth.day)
    return Math.max(0, now.year - birth.year - (hasHadBirthday ? 0 : 1))
}

function formatBs(date) {
    const nd = new NepaliDate(date)
    const symbols = Object.getOwnPropertySymbols(nd)
    const get = name => {
        const symbol = symbols.find(s => s.description === name)
        return symbol ? nd[symbol] : null
    }
    const year = get('Year')
    const month = get('MonthIndex')
    const day = get('Date')
    return year && month !== null && day ? `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}` : null
}
