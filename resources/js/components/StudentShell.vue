<template>
    <div class="student-app">
        <header class="student-header">
            <slot name="header">
                <RouterLink to="/aluno/inicio" class="student-header-brand" aria-label="WNFit — início">
                    <AppLogo compact />
                </RouterLink>
            </slot>
            <div class="student-header-actions"><StudentNotificationBell /><slot name="header-actions" /></div>
        </header>
        <main class="student-content"><slot /></main>
        <StudentWelcome2027 v-if="!hideNav && ['/aluno/inicio', '/aluno/perfil', '/aluno/treinos'].includes(route.path)" />
        <nav
            v-if="!hideNav"
            class="student-bottom-nav"
            aria-label="Menu do aluno"
        >
            <RouterLink
                to="/aluno/inicio"
                aria-label="Início"
                title="Início"
                :class="{ selected: route.path === '/aluno/inicio' }"
                ><House :size="22" aria-hidden="true" /><span class="hidden md:inline">Início</span></RouterLink
            >
            <RouterLink
                to="/aluno/treinos"
                aria-label="Treinos"
                title="Treinos"
                :class="{
                    selected:
                        route.path.startsWith('/aluno/treino') ||
                        route.path.includes('/sessao'),
                }"
                ><Dumbbell :size="22" aria-hidden="true" /><span class="hidden md:inline">Treinos</span></RouterLink
            >
            <RouterLink
                to="/aluno/perfil"
                aria-label="Perfil"
                title="Perfil"
                :class="{ selected: route.path === '/aluno/perfil' }"
                ><UserRound :size="22" aria-hidden="true" /><span class="hidden md:inline">Perfil</span></RouterLink
            >
        </nav>
    </div>
</template>
<script setup>
import AppLogo from "./AppLogo.vue";
import StudentNotificationBell from "./StudentNotificationBell.vue";
import StudentWelcome2027 from "./StudentWelcome2027.vue";
import { RouterLink, useRoute } from "vue-router";
import { House, Dumbbell, UserRound } from "lucide-vue-next";
defineProps({ hideNav: Boolean });
const route = useRoute();
</script>

<style scoped>
.student-header {
    padding-top: calc(18px + env(safe-area-inset-top, 0px));
    padding-bottom: 10px;
    gap: 16px;
}
.student-header-actions { display: flex; flex-shrink: 0; align-items: center; gap: 8px; margin-left: auto; }
.student-header-brand {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    gap: 8px;
}
.student-header-brand img {
    flex-shrink: 0;
}
.student-content {
    padding-top: 4px;
    padding-bottom: calc(116px + env(safe-area-inset-bottom, 0px));
}
.student-bottom-nav {
    bottom: calc(14px + env(safe-area-inset-bottom, 0px));
    width: min(calc(100% - 32px), 560px);
    padding: 7px;
    gap: 5px;
    border: 1px solid rgb(220 227 214 / 0.85);
    border-radius: 22px;
    background: #fff;
    backdrop-filter: none;
    -webkit-backdrop-filter: none;
    box-shadow: 0 8px 32px rgb(13 59 46 / 0.12), 0 2px 6px rgb(13 59 46 / 0.04);
}
.student-bottom-nav a {
    min-height: 48px;
    border-radius: 16px;
}
.student-bottom-nav a.selected {
    background: var(--wn-primary-soft);
    color: #0d3b2e;
}
</style>
