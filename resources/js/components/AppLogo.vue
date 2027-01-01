<template>
    <div :class="compact ? 'flex items-center gap-2' : 'flex items-center gap-3'">
        <img :src="brandIcon" alt="" class="shrink-0 object-contain" :class="[compact ? 'h-8 w-8 rounded-lg' : 'h-12 w-12', { 'rounded-xl': !dark && !compact }]">
        <div>
            <p :class="[titleClass, { 'app-logo-compact-title': compact }]">WN<span class="text-[var(--wn-primary-strong)]">Fit</span></p>
            <p v-if="!compact" :class="subtitleClass">{{ subtitle }}</p>
        </div>
    </div>
</template>

<script setup>
const props = defineProps({
    compact: { type: Boolean, default: false },
    dark: {
        type: Boolean,
        default: false,
    },
    subtitle: {
        type: String,
        default: 'Gestao que move resultados.',
    },
});

const brandIcon = props.dark ? '/icons/wnfit-symbol.svg' : '/icons/wnfit.svg';

const titleClass = props.dark
    ? 'font-display text-[2rem] font-bold leading-none text-white'
    : 'font-display text-[1.7rem] font-bold leading-none text-[var(--wn-ink)]';

const subtitleClass = props.dark
    ? 'mt-1 text-[0.68rem] font-medium uppercase text-white/60'
    : 'mt-1 text-[0.68rem] font-medium uppercase text-[var(--wn-muted)]';
</script>

<style scoped>
.app-logo-compact-title { font-size: 24px; letter-spacing: -0.02em; }
</style>
