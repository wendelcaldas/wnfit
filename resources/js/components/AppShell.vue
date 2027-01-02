<template>
    <div class="dashboard-shell min-h-screen bg-[var(--wn-canvas)]" :class="{ 'admin-redesign': visualRefresh }">
        <aside class="dashboard-sidebar hidden lg:flex">
            <div class="flex h-full flex-col px-5 py-6">
                <div class="px-2"><AppLogo :dark="visualRefresh" subtitle="" /></div>
                <nav class="mt-10 space-y-1.5" aria-label="Menu principal">
                    <template v-for="item in appNavigation" :key="item.label">
                        <p v-if="item === firstVisibleModule" class="px-3 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-widest text-slate-400">Módulos do ambiente</p>
                        <p v-if="item.internal" class="px-3 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-widest text-slate-400">Interno WNFit</p>
                        <RouterLink :to="item.to" class="sidebar-item" :class="isActive(item) ? 'sidebar-item-active' : ''">
                            <component :is="item.icon" class="h-5 w-5" />
                            <span>{{ item.label }}</span>
                        </RouterLink>
                    </template>
                </nav>
                <div class="sidebar-account mt-auto space-y-4">
                    <div class="flex items-center gap-3 rounded-[1.25rem] border border-[var(--wn-line)] bg-white px-4 py-4">
                        <div class="grid h-11 w-11 place-items-center rounded-xl bg-[var(--wn-neutral-soft)] font-semibold text-[var(--wn-neutral-strong)]">{{ auth.initials }}</div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-[var(--wn-ink)]">{{ auth.user?.name }}</p>
                            <p class="truncate text-sm text-[var(--wn-muted)]">Administrador</p>
                        </div>
                    </div>
                    <button type="button" class="btn-secondary w-full justify-center" @click="handleLogout">Sair</button>
                </div>
            </div>
        </aside>

        <div class="dashboard-main min-h-screen lg:pl-[292px]">
            <header class="dashboard-topbar"><div class="dashboard-container px-4 py-3 sm:px-6 xl:px-8"><div class="flex items-start justify-between gap-4"><div class="min-w-0 flex-1"><p class="text-xs font-semibold text-[var(--wn-primary-strong)]">{{ eyebrow }}</p><h1 class="mt-0.5 truncate text-xl font-bold text-[var(--wn-ink)] sm:text-2xl">{{ title }}</h1><p v-if="description" class="mt-0.5 hidden max-w-2xl truncate text-sm text-[var(--wn-muted)] sm:block">{{ description }}</p></div>
                        <div class="flex shrink-0 items-start gap-3"><div v-if="$slots['page-actions']" class="hidden items-center gap-3 md:flex"><slot name="page-actions" /></div><a href="/ajuda" class="header-support-link" aria-label="Central de suporte" title="Central de suporte"><CircleHelp :size="21" aria-hidden="true" /></a><NotificationBell /><HeaderAccount /></div></div><div v-if="$slots['page-actions']" class="mt-3 border-t border-[var(--wn-line)] pt-3 md:hidden"><slot name="page-actions" /></div></div></header>

            <main class="dashboard-content px-4 py-5 sm:px-6 xl:px-8"><div class="dashboard-container"><slot /></div></main>
            <StaffWelcome2027 />
            <nav class="mobile-tabbar lg:hidden"><RouterLink v-for="item in mobileNavigation" :key="item.label" :to="item.to" class="mobile-tabbar-item" :class="isActive(item) ? 'mobile-tabbar-item-active' : ''"><component :is="item.icon" class="h-5 w-5" /><span>{{ item.label }}</span></RouterLink></nav>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { CircleHelp } from 'lucide-vue-next';
import { RouterLink, useRoute, useRouter } from 'vue-router';

import AppLogo from './AppLogo.vue';
import StaffWelcome2027 from './StaffWelcome2027.vue';
import NotificationBell from './NotificationBell.vue';
import HeaderAccount from './HeaderAccount.vue';
import { appNavigation as navigationItems } from '../data/appNavigation';
import { useAuthStore } from '../stores/auth';

defineProps({ eyebrow: { type: String, default: 'Painel' }, title: { type: String, required: true }, description: { type: String, default: '' }, searchPlaceholder: { type: String, default: '' }, visualRefresh: { type: Boolean, default: true } });
const route = useRoute(); const router = useRouter(); const auth = useAuthStore();
const currentPath = computed(() => route.path);
const appNavigation = computed(() => navigationItems.filter((item) =>
    (!item.module || auth.organization?.modules?.[item.module]) && (!item.internal || auth.user?.isWnfitInternal)));
const firstVisibleModule = computed(() => appNavigation.value.find((item) => item.module));
const mobileNavigation = computed(() => appNavigation.value.filter((item) => ['Painel', 'Alunos', 'Financeiro', 'Treinos', 'Agenda'].includes(item.label)));
const isActive = (item) => item.activePaths ? item.activePaths.includes(currentPath.value) : item.to !== '#' && currentPath.value.startsWith(item.to);
const handleLogout = async () => { await auth.logout(); router.push('/entrar'); };
</script>

<style scoped>
.header-support-link { display: grid; place-items: center; width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px; color: var(--wn-muted); }
.header-support-link:hover { background: var(--wn-neutral-soft); color: var(--wn-ink); }
.header-support-link:focus-visible { outline: 2px solid var(--wn-primary-strong); outline-offset: 3px; }
</style>
