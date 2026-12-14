import { FolderKanban, Settings } from 'lucide-vue-next'

const CLAIM_GROUPS = ['Intimation', 'Check Reports', 'Finance', 'Claims', 'Fraud Detection', 'NIA Report', 'Surveyor Section']
const SETTINGS_ITEMS = ['Company Settings', 'Schedule Language', 'Fiscal Year', 'Quarter Management', 'Backup Data', 'Set Lookups']

// Wraps flat nav items into "Claim" and "Settings" parents (Settings sits right after Core HR).
export function groupNav(items) {
    const pick = (labels) => items.filter(i => labels.includes(i.label))
    const claim = pick(CLAIM_GROUPS).map(i => i.label === 'NIA Report' ? { ...i, label: 'NIA Reports' } : i)
    const settings = SETTINGS_ITEMS.map(l => items.find(i => i.label === l)).filter(Boolean)
    const premium = items.find(i => i.label === 'Premium Collection')
    const moved = new Set([...CLAIM_GROUPS, ...SETTINGS_ITEMS])
    const uw = items.find(i => i.label === 'Underwriting')
    if (uw && premium) moved.add('Premium Collection')
    const out = []
    let claimPlaced = false
    for (const item of items) {
        if (moved.has(item.label)) {
            if (!claimPlaced && CLAIM_GROUPS.includes(item.label)) {
                out.push({ label: 'Claim', icon: FolderKanban, children: claim })
                claimPlaced = true
            }
            continue
        }
        out.push(item.label === 'Underwriting' && premium ? { ...item, children: [...item.children, premium] } : item)
    }
    if (settings.length) {
        const at = out.findIndex(i => i.label === 'Core HR')
        const fallback = out.findIndex(i => i.label === 'HRM')
        const node = { label: 'Settings', icon: Settings, children: settings }
        out.splice(at >= 0 ? at + 1 : fallback >= 0 ? fallback + 1 : out.length, 0, node)
    }
    return out
}

// Depth-first leaf list with a unique key trail (parent>child) per leaf.
export function flattenLeaves(items, trail = []) {
    return items.flatMap(i => i.children?.length
        ? flattenLeaves(i.children, [...trail, i.label])
        : [{ ...i, key: [...trail, i.label].join('>'), trail }])
}
