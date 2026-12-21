<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, router, useForm } from "@inertiajs/vue3";

const props = defineProps({
    jobs: { type: Object, required: true },
    vehicles: { type: Array, default: () => [] },
    parties: { type: Array, default: () => [] },
    jobTypes: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const form = useForm({
    vehicle_id: "",
    party_id: "",
    title: "",
    job_type: "internal_prep",
    estimated_cost: "0.00",
    description: "",
});

const submit = () => {
    form.post(route("workshop-jobs.store"), { onSuccess: () => form.reset("title", "description", "estimated_cost") });
};

const changeStatus = (jobId, status) => {
    router.patch(route("workshop-jobs.status", jobId), { status }, { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Workshop Job Cards" />
        <FlashMessage />
        <PageHeader title="Workshop / Service Job Cards" subtitle="Track internal vehicle prep, detailing, repairs, and customer service jobs." />

        <section class="theme-form-card mb-6 p-4">
            <h3 class="mb-3 font-semibold">New Job Card</h3>
            <form class="grid gap-3 md:grid-cols-3" @submit.prevent="submit">
                <input v-model="form.title" placeholder="Job Title (e.g. Full Detailing / Oil Change)" class="theme-form-input w-full" required />
                <select v-model="form.vehicle_id" class="theme-form-input w-full">
                    <option value="">Select Vehicle (Optional)</option>
                    <option v-for="v in vehicles" :key="v.id" :value="v.id">{{ v.title }} {{ v.registration_number }}</option>
                </select>
                <select v-model="form.party_id" class="theme-form-input w-full">
                    <option value="">Customer / Vendor (Optional)</option>
                    <option v-for="p in parties" :key="p.id" :value="p.id">{{ p.name }}</option>
                </select>
                <select v-model="form.job_type" class="theme-form-input w-full">
                    <option v-for="t in jobTypes" :key="t" :value="t">{{ t.replace(/_/g, ' ').toUpperCase() }}</option>
                </select>
                <input v-model="form.estimated_cost" type="number" step="0.01" min="0" placeholder="Estimated Cost" class="theme-form-input w-full" />
                <button type="submit" class="theme-btn-primary" :disabled="form.processing">Create Job Card</button>
            </form>
        </section>

        <section class="theme-form-card overflow-x-auto p-4">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-xs uppercase text-slate-500">
                        <th class="py-2">Job #</th>
                        <th class="py-2">Title</th>
                        <th class="py-2">Vehicle</th>
                        <th class="py-2">Type</th>
                        <th class="py-2 text-right">Est. Cost</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="job in jobs.data" :key="job.id" class="border-b">
                        <td class="py-2 font-medium">{{ job.job_number }}</td>
                        <td class="py-2">{{ job.title }}</td>
                        <td class="py-2">{{ job.vehicle || '-' }}</td>
                        <td class="py-2 uppercase text-xs">{{ job.job_type.replace(/_/g, ' ') }}</td>
                        <td class="py-2 text-right">{{ job.estimated_cost }}</td>
                        <td class="py-2">
                            <select :value="job.status" class="theme-form-input !py-1 !text-xs" @change="changeStatus(job.id, $event.target.value)">
                                <option v-for="s in statuses" :key="s" :value="s">{{ s.replace(/_/g, ' ').toUpperCase() }}</option>
                            </select>
                        </td>
                    </tr>
                    <tr v-if="!jobs.data.length"><td colspan="6" class="py-4 text-center text-slate-500">No job cards created yet.</td></tr>
                </tbody>
            </table>
        </section>
    </AuthenticatedLayout>
</template>
