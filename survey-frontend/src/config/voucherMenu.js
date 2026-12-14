import { ArrowDownCircle, ArrowUpCircle, FileText, PlusCircle } from 'lucide-vue-next'
import { VOUCHER_FORMS } from '@/lib/voucherForms'

const ICONS = {
    'journal-voucher': FileText,
    'payment-voucher': ArrowUpCircle,
    'bank-receipt-voucher': ArrowDownCircle,
}

// Create Voucher menu group: one form per manual voucher type.
export const voucherMenu = () => ({
    label: 'Create Voucher',
    icon: PlusCircle,
    children: Object.entries(VOUCHER_FORMS).map(([slug, form]) => ({ label: form.label, icon: ICONS[slug], path: form.path })),
})
