<template>
    <ProfileSideNav title="General Info" :items="SECTIONS">
        <template #default="{ item }">
            <ProfileDetailsForm v-if="item.id === 'basic'" :key="item.id" :employee="employee" :lookups="lookups" :options="options"
                :can-manage="canManage" :sections="['personal', 'employment', 'address']" @saved="emit('saved', $event)" />

            <ProfileDetailsForm v-else-if="item.id === 'social'" :key="item.id" :employee="employee" :lookups="lookups" :options="options"
                :can-manage="canManage" :sections="[]" @saved="emit('saved', $event)">
                <template #default="{ form }">
                    <AppCard title="Social Profile" subtitle="Usernames or profile links.">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <AppInput v-for="field in SOCIAL" :key="field.key" v-model="form[field.key]" :label="field.label"
                                :placeholder="field.placeholder" :readonly="!canManage" />
                        </div>
                    </AppCard>
                </template>
            </ProfileDetailsForm>

            <ProfileRecords v-else :key="item.id" :resource="item.id" :employee-id="employee.id" :lookups="lookups" :can-manage="canManage" />
        </template>
    </ProfileSideNav>
</template>

<script setup>
import AppCard from '@/components/ui/AppCard.vue'
import AppInput from '@/components/ui/AppInput.vue'
import ProfileSideNav from '@/views/hr/employees/profile/ProfileSideNav.vue'
import ProfileDetailsForm from '@/views/hr/employees/profile/ProfileDetailsForm.vue'
import ProfileRecords from '@/views/hr/employees/profile/ProfileRecords.vue'

defineProps({
    employee: { type: Object, required: true },
    lookups: { type: Object, required: true },
    options: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
})
const emit = defineEmits(['saved'])

const SECTIONS = [
    { id: 'basic', label: 'Basic' },
    { id: 'contacts', label: 'Emergency Contacts' },
    { id: 'social', label: 'Social Profile' },
    { id: 'qualifications', label: 'Qualification' },
    { id: 'work-experiences', label: 'Work Experience' },
]

const SOCIAL = [
    { key: 'facebook_id', label: 'Facebook', placeholder: 'facebook.com/…' },
    { key: 'linkedin_id', label: 'LinkedIn', placeholder: 'linkedin.com/in/…' },
    { key: 'twitter_id', label: 'X / Twitter', placeholder: '@handle' },
    { key: 'skype_id', label: 'Skype', placeholder: 'Skype ID' },
    { key: 'whatsapp_id', label: 'WhatsApp', placeholder: 'Phone number' },
]

</script>
