<script setup>
import ReportDashboard from "./ReportDashboard.vue";
import Detail from "./Detail.vue";

defineProps({
    reportTypes: Array, report: String, dashboard: Object, vehicleCategories: Array,
    columns: Array, rows: Object, totals: Object, stockAsOf: String, filters: Object,
    vehicles: Array, parties: Array, categories: Array, methods: Array,
});
</script>

<template>
    <ReportDashboard v-if="report === 'overview'" :dashboard="dashboard" :filters="filters"
        :vehicle-categories="vehicleCategories" :report-types="reportTypes" />
    <Detail v-else v-bind="$props" />
</template>
