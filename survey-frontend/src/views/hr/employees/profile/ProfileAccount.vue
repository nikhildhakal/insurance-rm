<template>
    <AppCard title="Login Account" subtitle="The survey user this employee signs in as.">
        <div v-if="!employee.account" class="py-6 text-sm text-gray-500">This employee has no login account.</div>
        <div v-else class="space-y-4">
            <dl class="grid grid-cols-[8rem_1fr] gap-y-2 text-sm">
                <dt class="text-gray-500">Roles</dt>
                <dd class="flex flex-wrap gap-1">
                    <span v-for="role in employee.account.roles" :key="role"
                        class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ role }}</span>
                    <span v-if="!employee.account.roles.length" class="text-gray-500">—</span>
                </dd>
                <dt class="text-gray-500">Status</dt>
                <dd>
                    <span :class="['inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium', employee.account.disabled
                        ? 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'
                        : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300']">
                        {{ employee.account.disabled ? 'Disabled' : 'Enabled' }}
                    </span>
                </dd>
            </dl>
            <p class="text-xs text-gray-500">Roles and account status are managed in User Management.</p>

            <fieldset v-if="!selfService" :disabled="!canManage" class="grid gap-3 sm:grid-cols-2">
                <AppInput v-model="email" label="Login Email" type="email" required :error="err('account_email')" />
                <AppInput v-model="password" label="New Password" type="password" hint="Leave empty to keep the current password" :error="err('password')" />
            </fieldset>
            <div v-if="canManage && !selfService" class="flex justify-end">
                <AppButton variant="success" :loading="saving" @click="save">Save Changes</AppButton>
            </div>

            <!-- The employee's own profile: login email is read-only, password changes need the current one. -->
            <template v-if="selfService">
                <dl class="grid grid-cols-[8rem_1fr] gap-y-2 text-sm">
                    <dt class="text-gray-500">Login Email</dt>
                    <dd class="text-gray-800 dark:text-gray-200">{{ employee.account.email }}</dd>
                </dl>
                <div class="border-t border-gray-100 pt-4 dark:border-gray-800">
                    <h4 class="mb-3 text-sm font-semibold text-gray-900 dark:text-gray-100">Change Password</h4>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <AppInput v-model="pwd.current_password" label="Current Password" type="password" required
                            :error="pwdErr('current_password')" />
                        <AppInput v-model="pwd.password" label="New Password" type="password" required hint="At least 8 characters"
                            :error="pwdErr('password')" />
                        <AppInput v-model="pwd.password_confirmation" label="Confirm New Password" type="password" required
                            :error="pwdErr('password_confirmation')" />
                    </div>
                    <div class="mt-3 flex justify-end">
                        <AppButton variant="success" :loading="changingPassword" @click="changePassword">Change Password</AppButton>
                    </div>
                </div>
            </template>
        </div>
    </AppCard>
</template>

<script setup>
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'
import AppCard from '@/components/ui/AppCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { employeeForm, employeePayload } from '@/views/hr/employees/employeeFields'
import api from '@/lib/axios'

const props = defineProps({
    employee: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
    // The signed-in employee looking at their own profile.
    isSelf: { type: Boolean, default: false },
})
const emit = defineEmits(['saved'])

const email = ref(props.employee.account?.email || '')
const password = ref('')
const errors = ref({})
const saving = ref(false)
const err = (key) => errors.value[key]?.[0]

// HR keeps the full account form even on their own profile; employees get the password change instead.
const selfService = computed(() => props.isSelf && !props.canManage)
const emptyPwd = () => ({ current_password: '', password: '', password_confirmation: '' })
const pwd = ref(emptyPwd())
const pwdErrors = ref({})
const changingPassword = ref(false)
const pwdErr = (key) => pwdErrors.value[key]?.[0]

async function changePassword() {
    pwdErrors.value = {}
    if (!pwd.value.current_password) pwdErrors.value.current_password = ['Enter your current password']
    if (pwd.value.password.length < 8) pwdErrors.value.password = ['The new password must be at least 8 characters']
    else if (pwd.value.password !== pwd.value.password_confirmation) pwdErrors.value.password_confirmation = ['The passwords do not match']
    if (Object.keys(pwdErrors.value).length) return

    changingPassword.value = true
    try {
        await api.post('/api/profile/update', pwd.value)
        toast.success('Password changed')
        pwd.value = emptyPwd()
    } catch (e) {
        const data = e.response?.data || {}
        pwdErrors.value = data.errors || (e.response?.status === 422 ? { current_password: [data.message] } : {})
        if (!data.errors && e.response?.status !== 422) toast.error(data.message || 'Failed to change password')
    } finally {
        changingPassword.value = false
    }
}

async function save() {
    errors.value = {}
    saving.value = true
    try {
        // The update endpoint saves the whole employee, so send the stored fields unchanged.
        const body = { ...employeePayload(employeeForm(props.employee)), account_email: email.value }
        if (password.value) body.password = password.value
        const { data } = await api.put(`/api/hr/employees/${props.employee.id}`, body)
        toast.success('Login account updated')
        password.value = ''
        emit('saved', data)
    } catch (e) {
        errors.value = e.response?.data?.errors || {}
        toast.error(Object.values(errors.value)[0]?.[0] || e.response?.data?.message || 'Failed to update login account')
    } finally {
        saving.value = false
    }
}
</script>
