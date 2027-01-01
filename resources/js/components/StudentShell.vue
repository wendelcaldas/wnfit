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
                v-if="auth.student?.canAccessSchedule"
                to="/aluno/agenda"
                aria-label="Agenda"
                title="Agenda"
                :class="{ selected: route.path === '/aluno/agenda' }"
                ><CalendarCheck :size="22" aria-hidden="true" /><span class="hidden md:inline">Agenda</span></RouterLink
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
import { RouterLink, useRoute } from "vue-router";
import { House, Dumbbell, CalendarCheck, UserRound } from "lucide-vue-next";
import { useStudentAuthStore } from "../stores/studentAuth";
defineProps({ hideNav: Boolean });
const auth = useStudentAuthStore();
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
}
</style>
