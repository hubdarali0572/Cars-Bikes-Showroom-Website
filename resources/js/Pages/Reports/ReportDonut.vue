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
        <div class="donut-ring" :style="{ background }" aria-hidden="true"><span></span></div>
        <ul>
            <li v-for="segment in segments" :key="segment.name">
                <i :style="{ background: segment.color }"></i>
                <span>{{ segment.name }} <small>{{ total ? (segment.amount / total * 100).toFixed(1) : 0 }}%</small></span>
                <b>{{ format(segment.amount) }}</b>
            </li>
        </ul>
        <p v-if="!total">—</p>
    </div>
</template>

<style scoped>
.donut { min-width: 0; }
h3 { font-size: .8rem; font-weight: 650; margin-bottom: .6rem; }
.donut-ring { width: 92px; aspect-ratio: 1; border-radius: 50%; display: grid; place-items: center; margin: .4rem auto .75rem; }
.donut-ring span { width: 60%; aspect-ratio: 1; border-radius: 50%; background: var(--report-surface, white); }
li { display: flex; align-items: baseline; gap: .35rem; font-size: .7rem; padding: .2rem 0; }
li i { width: .55rem; height: .55rem; border-radius: 50%; flex: none; }
li span { flex: 1; min-width: 0; overflow-wrap: anywhere; }
li small { display: block; color: #64748b; }
li b { text-align: end; font-variant-numeric: tabular-nums; }
</style>
