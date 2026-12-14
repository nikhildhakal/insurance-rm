<template>
    <AppLayout>
        <div ref="formRoot" class="max-w-5xl mx-auto space-y-3 pb-20">
            <div class="min-w-0">
                <router-link to="/hr/employees" class="text-xs text-indigo-600 hover:underline">← Employees</router-link>
                <h1 class="text-lg font-semibold truncate">Add Employee</h1>
            </div>

            <AppCard title="Login Account" subtitle="Every employee is a system user.">
                <div class="inline-flex rounded-lg border border-gray-200 dark:border-gray-700 p-0.5 text-xs mb-3" role="group" aria-label="Account type">
                    <button v-for="opt in accountModes" :key="opt.value" type="button"
                        :class="['px-3 py-1 rounded-md cursor-pointer', accountMode === opt.value
                            ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800']"
                        @click="accountMode = opt.value">{{ opt.label }}</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <template v-if="accountMode === 'existing'">
                        <AppSelect v-model="account.user_id" label="Existing User" :options="userOptions" required
                            search-placeholder="Search by name or email" :error="err('user_id')" />
                        <p class="text-xs text-gray-500 self-end pb-2">Only users without an employee record are listed.</p>
                    </template>
                    <template v-else>
                        <AppInput v-model="account.account_email" label="Login Email" type="email" required :error="err('account_email')" />
                        <AppInput v-model="account.password" label="Password" type="password"
                            hint="Optional. Without one the user cannot sign in yet." :error="err('password')" />
                    </template>
                </div>
            </AppCard>

            <EmployeeFields v-model="form" :lookups="lookups" :options="options" :errors="errors" />
        </div>

        <div class="fixed bottom-16 md:bottom-0 left-0 right-0 md:left-auto md:w-[calc(100%-14rem)] z-20 border-t border-gray-200 dark:border-gray-800 bg-white/95 dark:bg-gray-900/95 backdrop-blur px-4 py-2.5 flex justify-end gap-2">
            <AppButton variant="secondary" @click="router.push('/hr/employees')">Cancel</AppButton>
            <AppButton variant="success" :loading="saving" @click="save">Create Employee</AppButton>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLayout from '@/layouts/AppLayout.vue'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import EmployeeFields from '@/views/hr/employees/EmployeeFields.vue'
import { emptyEmployee, employeePayload } from '@/views/hr/employees/employeeFields'
import api from '@/lib/axios'

// Add Employee. Editing happens on the employee profile (EmployeeProfile.vue).
const router = useRouter()

const accountModes = [
    { value: 'new', label: 'New login account' },
    { value: 'existing', label: 'Link existing user' },
]
const accountMode = ref('new')
const form = ref(emptyEmployee())
const account = ref({ user_id: null, account_email: '', password: '' })
const errors = ref({})
const saving = ref(false)
const lookups = ref({})
const options = ref({ genders: [], marital_statuses: [], payslip_types: [] })
const availableUsers = ref([])
const formRoot = ref(null)

const err = (key) => errors.value[key]?.[0]
const userOptions = computed(() => availableUsers.value.map(u => ({ value: u.id, label: `${u.name} — ${u.email}` })))

// Prefill names from the linked user so the form is quicker to complete.
watch(() => account.value.user_id, (id) => {
    const user = availableUsers.value.find(u => String(u.id) === String(id))
    if (!user || form.value.first_name) return
    const [first, ...rest] = user.name.split(' ')
    form.value.first_name = first
    form.value.last_name = rest.join(' ') || null
    form.value.email ||= user.email
})

function payload() {
    const body = employeePayload(form.value)
    if (accountMode.value === 'existing') {
        body.user_id = account.value.user_id
    } else {
        body.account_email = account.value.account_email
        if (account.value.password) body.password = account.value.password
    }
    return body
}

async function save() {
    errors.value = {}
    saving.value = true
    try {
        const { data } = await api.post('/api/hr/employees', payload())
        toast.success('Employee created')
        router.push(`/hr/employees/${data.id}/profile`)
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {}
            toast.error('Please fix the highlighted fields')
            await nextTick()
            formRoot.value?.querySelector('.text-red-600, .text-red-500')
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' })
        } else {
            toast.error(e.response?.data?.message || 'Failed to save employee')
        }
    } finally {
        saving.value = false
    }
}

onMounted(async () => {
    await Promise.allSettled([
        api.get('/api/hr/lookups').then(({ data }) => { lookups.value = data }),
        api.get('/api/hr/employees/options').then(({ data }) => { options.value = data }),
        api.get('/api/hr/employees/available-users').then(({ data }) => { availableUsers.value = data }),
    ])

    // New employees start on the default office shift.
    if (!form.value.office_shift_id) {
        form.value.office_shift_id = (lookups.value.office_shifts || []).find(s => s.is_default)?.id ?? null
    }
})
</script>
