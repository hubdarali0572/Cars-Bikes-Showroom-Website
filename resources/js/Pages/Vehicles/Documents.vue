<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";

const props = defineProps({
    vehicle: { type: Object, required: true },
    documents: { type: Array, default: () => [] },
    documentTypes: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const form = useForm({
    document_type: "smart_card",
    title: "",
    document_number: "",
    status: "available",
    issued_at: "",
    expires_at: "",
    notes: "",
    file: null,
});

const submit = () => {
    form.post(route("vehicles.documents.store", props.vehicle.id), {
        forceFormData: true,
        onSuccess: () => form.reset("title", "document_number", "issued_at", "expires_at", "notes", "file"),
    });
};

const removeDoc = (id) => {
    if (confirm("Delete this document?")) {
        router.delete(route("vehicles.documents.destroy", [props.vehicle.id, id]));
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Documents — ${vehicle.title}`" />
        <FlashMessage />
        <PageHeader :title="`Documents Vault: ${vehicle.title}`" :subtitle="`Reg: ${vehicle.registration_number || '-'} | Chassis: ${vehicle.chassis_number || '-'}`">
            <Link :href="route('vehicles.index')" class="theme-btn-secondary !h-8 !px-3 !text-xs">Back</Link>
        </PageHeader>

        <section class="theme-form-card mb-6 p-4">
            <h3 class="mb-3 font-semibold">Add Vehicle Document</h3>
            <form class="grid gap-3 md:grid-cols-3" @submit.prevent="submit">
                <select v-model="form.document_type" class="theme-form-input w-full">
                    <option v-for="t in documentTypes" :key="t" :value="t">{{ t.replace(/_/g, ' ').toUpperCase() }}</option>
                </select>
                <input v-model="form.title" placeholder="Document Title" class="theme-form-input w-full" required />
                <input v-model="form.document_number" placeholder="Document / File #" class="theme-form-input w-full" />
                <select v-model="form.status" class="theme-form-input w-full">
                    <option v-for="s in statuses" :key="s" :value="s">{{ s.replace(/_/g, ' ').toUpperCase() }}</option>
                </select>
                <input v-model="form.issued_at" type="date" class="theme-form-input w-full" />
                <input v-model="form.expires_at" type="date" class="theme-form-input w-full" />
                <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="theme-form-input w-full md:col-span-2" @input="form.file = $event.target.files[0]" />
                <button type="submit" class="theme-btn-primary" :disabled="form.processing">Upload Document</button>
                <InputError :message="form.errors.title || form.errors.file" class="md:col-span-3" />
            </form>
        </section>

        <section class="theme-form-card overflow-x-auto p-4">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-xs uppercase text-slate-500">
                        <th class="py-2">Type</th>
                        <th class="py-2">Title</th>
                        <th class="py-2">Number</th>
                        <th class="py-2">Status</th>
                        <th class="py-2">Expiry</th>
                        <th class="py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="doc in documents" :key="doc.id" class="border-b">
                        <td class="py-2">{{ doc.document_type.replace(/_/g, ' ') }}</td>
                        <td class="py-2 font-medium">{{ doc.title }}</td>
                        <td class="py-2">{{ doc.document_number || '-' }}</td>
                        <td class="py-2 uppercase text-xs">{{ doc.status.replace(/_/g, ' ') }}</td>
                        <td class="py-2">{{ doc.expires_at || '-' }}</td>
                        <td class="py-2 text-right space-x-2">
                            <a v-if="doc.has_file" :href="route('vehicles.documents.download', [vehicle.id, doc.id])" class="text-sky-600 hover:underline">Download</a>
                            <button type="button" class="text-rose-600 hover:underline" @click="removeDoc(doc.id)">Delete</button>
                        </td>
                    </tr>
                    <tr v-if="!documents.length"><td colspan="6" class="py-4 text-center text-slate-500">No documents uploaded yet.</td></tr>
                </tbody>
            </table>
        </section>
    </AuthenticatedLayout>
</template>
