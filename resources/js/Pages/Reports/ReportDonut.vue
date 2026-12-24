<script setup>
import { computed } from "vue";

const props = defineProps({ title: String, segments: { type: Array, default: () => [] }, format: Function });
const total = computed(() => props.segments.reduce((sum, segment) => sum + segment.amount, 0));
const background = computed(() => {
    if (!total.value) return "#94a3b833";
    let offset = 0;
    return "conic-gradient(" + props.segments.map((segment) => {
        const start = offset;
        offset += segment.amount / total.value * 100;
        return `${segment.color} ${start}% ${offset}%`;
    }).join(", ") + ")";
});
</script>

<template>
    <div class="donut">
        <h3>{{ title }}</h3>
        <div class="donut-row">
            <div class="donut-ring" :style="{ background }" aria-hidden="true"><span></span></div>
            <ul>
                <li v-for="segment in segments" :key="segment.name">
                    <i :style="{ background: segment.color }"></i>
                    <span>{{ segment.name }} <small>{{ total ? (segment.amount / total * 100).toFixed(1) : 0 }}%</small></span>
                    <b>{{ format(segment.amount) }}</b>
                </li>
            </ul>
        </div>
        <p v-if="!total">—</p>
    </div>
</template>

<style scoped>
.donut { min-width: 0; display: grid; gap: 0.35rem; }
h3 { font-size: 0.75rem; font-weight: 700; color: var(--color-heading, #132238); }
.donut-row { display: flex; align-items: center; gap: 0.65rem; min-width: 0; }
.donut-ring { width: 88px; height: 88px; flex: 0 0 88px; border-radius: 50%; display: grid; place-items: center; }
.donut-ring span { width: 60%; aspect-ratio: 1; border-radius: 50%; background: var(--report-surface, var(--color-surface, #fff)); }
ul { flex: 1; min-width: 0; margin: 0; padding: 0; list-style: none; display: grid; gap: 0.2rem; }
li { display: flex; align-items: baseline; gap: 0.35rem; font-size: 0.68rem; padding: 0.1rem 0; }
li i { width: 0.5rem; height: 0.5rem; border-radius: 2px; flex: none; }
li span { flex: 1; min-width: 0; color: var(--color-text-muted, #5b6b82); overflow-wrap: anywhere; }
li small { display: block; font-size: 0.62rem; color: var(--color-text-muted, #64748b); }
li b { color: var(--color-heading, #132238); text-align: end; font-variant-numeric: tabular-nums; white-space: nowrap; }
</style>
