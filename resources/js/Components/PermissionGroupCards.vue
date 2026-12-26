<script setup>
import { useI18n } from "@/composables/useI18n";

defineProps({
    groups: {
        type: Object,
        required: true,
    },
    modelValue: {
        type: Array,
        required: true,
    },
    embedded: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["update:modelValue"]);
const { t } = useI18n();

const permissionLabel = (name) => {
    const action = (name || "").split(" ")[0];
    const translated = t(`permissions.${action}`);

    return translated.startsWith("permissions.") ? action : translated;
};

const groupLabel = (groupName) => {
    const translated = t(groupName);
    if (translated && translated !== groupName) return translated;
    const raw = String(groupName || "").replace(/^permissions\.groups\./, "");
    return raw.toLowerCase().replaceAll("_", " ").replace(/\b\w/g, (c) => c.toUpperCase());
};

const selectedIds = (value) => value.map((id) => Number(id));

const isChecked = (ids, permissionId) =>
    selectedIds(ids).includes(Number(permissionId));

const selectedCount = (ids, permissions) =>
    permissions.filter((permission) => isChecked(ids, permission.id)).length;

const isGroupFull = (ids, permissions) =>
    permissions.length > 0 &&
    permissions.every((permission) => isChecked(ids, permission.id));

const togglePermission = (ids, permissionId, checked) => {
    const current = selectedIds(ids);
    const id = Number(permissionId);

    if (checked) {
        if (!current.includes(id)) {
            emit("update:modelValue", [...current, id]);
        }
        return;
    }

    emit(
        "update:modelValue",
        current.filter((value) => value !== id),
    );
};

const toggleGroup = (ids, permissions, checked) => {
    const current = selectedIds(ids);
    const groupIds = permissions.map((permission) => Number(permission.id));

    if (checked) {
        emit("update:modelValue", [...new Set([...current, ...groupIds])]);
        return;
    }

    emit(
        "update:modelValue",
        current.filter((id) => !groupIds.includes(id)),
    );
};
</script>

<template>
    <div :class="embedded ? '' : 'theme-form-card'">
        <div class="border border-slate-200 dark:border-slate-700 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-700">
                            <th class="py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider dark:text-slate-400">
                            {{ t('roles.modules') || 'MODULES' }}
                            </th>
                            <th class="py-3 px-4 text-xs font-semibold uppercase tracking-wider text-right" style="color: var(--color-primary)">
                                {{ t('roles.permissions') || 'PERMISSIONS' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-white dark:bg-slate-900">
                        <tr
                            v-for="(permissions, groupName) in groups"
                            :key="groupName"
                            class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-colors"
                        >
                            <td class="py-1.5 px-4 align-middle whitespace-nowrap">
                                <span class="font-semibold text-sm text-slate-700 dark:text-slate-200 capitalize">
                                    {{ groupLabel(groupName) }}
                                </span>
                            </td>
                            <td class="py-1.5 px-4 align-middle text-right">
                                <div class="flex flex-nowrap justify-end gap-1 items-center whitespace-nowrap">
                                    <!-- All Checkbox -->
                                    <label
                                        class="inline-flex shrink-0 items-center gap-1 px-1.5 py-1 border rounded-md text-sm font-semibold cursor-pointer transition-colors border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200"
                                        :class="{ 'ring-1 bg-slate-100 dark:bg-slate-700': isGroupFull(modelValue, permissions) }"
                                        :style="isGroupFull(modelValue, permissions) ? { borderColor: 'var(--color-primary)', color: 'var(--color-primary)' } : {}"
                                    >
                                        <span class="uppercase text-xs tracking-wider">{{ t('common.all') || 'ALL' }}</span>
                                        <input
                                            type="checkbox"
                                            class="theme-form-checkbox h-3.5 w-3.5 rounded border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:ring-offset-slate-800"
                                            style="accent-color: var(--color-primary)"
                                            :checked="isGroupFull(modelValue, permissions)"
                                            @change="toggleGroup(modelValue, permissions, $event.target.checked)"
                                        />
                                    </label>

                                    <!-- Individual Permissions Checkboxes -->
                                    <label
                                        v-for="permission in permissions"
                                        :key="permission.id"
                                        class="inline-flex shrink-0 items-center gap-1 px-1.5 py-1 border rounded-md text-sm font-medium cursor-pointer transition-colors border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700/50"
                                        :class="{ 'bg-slate-100 dark:bg-slate-700': isChecked(modelValue, permission.id) }"
                                        :style="isChecked(modelValue, permission.id) ? { borderColor: 'var(--color-primary)', color: 'var(--color-primary)' } : {}"
                                    >
                                        <span class="uppercase text-xs tracking-wider">{{ permissionLabel(permission.name) }}</span>
                                        <input
                                            type="checkbox"
                                            class="theme-form-checkbox h-3.5 w-3.5 rounded border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:ring-offset-slate-800"
                                            style="accent-color: var(--color-primary)"
                                            :checked="isChecked(modelValue, permission.id)"
                                            @change="togglePermission(modelValue, permission.id, $event.target.checked)"
                                        />
                                    </label>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
