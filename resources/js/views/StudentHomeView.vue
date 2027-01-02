<template>
    <StudentShell>
        <template #header>
            <div class="student-home-heading">
                <div class="min-w-0">
                    <h1 class="font-display text-2xl font-bold tracking-tight">Olá, {{ firstName }}</h1>
                    <p class="mt-1 text-xs text-[var(--wn-muted)]">
                        <template v-if="!loading && !error">{{ data.weekCompleted }}<template v-if="weeklyGoal"> de {{ weeklyGoal }}</template> {{ data.weekCompleted === 1 ? 'treino concluído' : 'treinos concluídos' }} nesta semana</template>
                        <template v-else>Vamos no seu ritmo.</template>
                    </p>
                </div>
            </div>
        </template>
        <p v-if="loading" class="student-card" role="status">
            Preparando seu espaço…
        </p>
        <div v-else-if="error" class="student-error" role="alert">
            {{ error }}
            <button class="underline" @click="load">Tentar novamente</button>
        </div>
        <template v-else>
            <section class="student-week-overview mb-6" aria-labelledby="student-week-title">
                <h2 id="student-week-title" class="sr-only">Sua semana</h2>
                <ul class="student-week-days" aria-label="Treinos concluídos por dia da semana">
                    <li v-for="day in data.weekDays" :key="day.date">
                    <button type="button" class="student-week-day" :disabled="!day.completed && !day.isToday" @click="openDay(day)"
                        :class="{ 'is-completed': day.completed > 0, 'is-today': day.isToday, 'is-future': day.isFuture, 'is-selected': selectedDate === day.date }"
                        :aria-pressed="selectedDate === day.date"
                        :aria-current="day.isToday ? 'date' : undefined"
                        :aria-label="day.label + ', dia ' + day.day + ': ' + (day.completed ? day.completed + ' treino(s) concluído(s)' : day.isFuture ? 'ainda não chegou' : 'nenhum treino concluído')">
                        <span class="student-week-label">{{ day.label }}</span>
                        <span class="student-week-date">{{ day.day }}</span>
                        <span class="student-week-dot" :class="{ 'has-workout': day.completed > 0 }" aria-hidden="true"></span>
                    </button>
                    </li>
                </ul>
            </section>
            <section aria-labelledby="selected-workout-title">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 id="selected-workout-title" class="text-lg font-bold">Treino do dia</h2>
                    <span class="text-xs text-[var(--wn-muted)]">{{ selectedDateLabel }}</span>
                </div>
                <div aria-live="polite">
                    <template v-if="selectedDay?.sessions?.length">
                        <article v-for="session in selectedDay.sessions" :key="session.id" class="student-hero student-workout-card mb-3">
                            <span class="student-overline">TREINO CONCLUÍDO</span>
                            <h3 class="mt-3 font-display text-2xl font-bold">{{ session.name }}</h3>
                            <p v-if="session.focus" class="mt-2 text-sm text-white/75">{{ session.focus }}</p>
                            <dl class="student-workout-summary">
                                <div><dt>Exercícios</dt><dd>{{ session.exercisesCount }}</dd></div>
                                <div><dt>Séries feitas</dt><dd>{{ session.completedSets }}</dd></div>
                                <div v-if="session.durationMinutes !== null"><dt>Duração</dt><dd>{{ session.durationMinutes }} <span>min</span></dd></div>
                            </dl>
                            <RouterLink :to="'/aluno/sessao/' + session.id" class="student-workout-secondary student-workout-single-action">Ver treino concluído<ArrowRight :size="16" aria-hidden="true" /></RouterLink>
                        </article>
                    </template>
                    <article v-else-if="data.activeSession || availableDay" class="student-hero student-workout-card">
                        <span class="student-overline">{{ data.activeSession ? 'EM ANDAMENTO' : 'DISPONÍVEL NA SUA FICHA' }}</span>
                        <h3 class="mt-3 font-display text-2xl font-bold">{{ currentWorkout.name }}</h3>
                        <p v-if="currentWorkout.focus" class="mt-2 text-sm text-white/75">{{ currentWorkout.focus }}</p>
                        <dl class="student-workout-summary">
                            <div><dt>Exercícios</dt><dd>{{ currentWorkout.exercises?.length || 0 }}</dd></div>
                            <div><dt>Séries</dt><dd>{{ currentSets }}</dd></div>
                            <div><dt>Por semana</dt><dd>{{ weeklyGoal }} <span>treinos</span></dd></div>
                        </dl>
                        <RouterLink to="/aluno/treinos" class="student-workout-primary">{{ data.activeSession ? 'Continuar treino' : 'Acessar treino' }}<ArrowRight :size="16" aria-hidden="true" /></RouterLink>
                    </article>
                    <WorkoutAvailabilityNotice v-else :access="data.planAccess" />
                </div>
            </section>
            <section v-if="data.progressHighlight" class="student-progress-highlight" aria-labelledby="student-progress-title">
                <span class="student-progress-icon"><component :is="progressIcon" :size="23" :stroke-width="1.6" aria-hidden="true" /></span>
                <div>
                    <h2 id="student-progress-title" class="student-progress-label">Sua evolução</h2>
                    <p class="student-progress-message">{{ data.progressHighlight.message }}</p>
                </div>
            </section>
            <StudentFeedbackCard v-if="data.progressHighlight && data.progressHighlight.kind !== 'first_workout'" />
        </template>
    </StudentShell>
</template>
<script setup>
import { computed, onMounted, ref } from "vue";
import { RouterLink } from "vue-router";
import { ArrowRight, Play, Sparkles, Check, TrendingUp, CalendarDays } from "lucide-vue-next";
import StudentShell from "../components/StudentShell.vue";
import StudentFeedbackCard from "../components/StudentFeedbackCard.vue";
import { useStudentAuthStore } from "../stores/studentAuth";
import WorkoutAvailabilityNotice from "../components/WorkoutAvailabilityNotice.vue";
import { useWorkoutExpiry, expiredWorkoutMessage } from "../composables/useWorkoutExpiry";
const auth = useStudentAuthStore();
const selectedDate = ref(null);
const selectedDay = computed(() => data.value.weekDays?.find(day => day.date === selectedDate.value));
const availableDay = computed(() => data.value.nextWorkout);
const currentWorkout = computed(() => data.value.activeSession?.snapshot ?? availableDay.value);
const currentSets = computed(() => (currentWorkout.value?.exercises ?? []).reduce((total, item) => total + Number(item.sets || 0), 0));
const selectedDateLabel = computed(() => selectedDate.value ? new Date(selectedDate.value + 'T12:00:00').toLocaleDateString('pt-BR', { weekday: 'short', day: 'numeric', month: 'short' }) : '');
function openDay(day) { selectedDate.value = day.date; }
function selectToday() { selectedDate.value = data.value.weekDays?.find(day => day.isToday)?.date; }
const firstName = computed(() => auth.student?.name.split(" ")[0]);
const data = ref({ history: [] });
const progressIcon = computed(() => ({ first_workout: Play, first_completed: Sparkles, weekly_goal: Check, monthly: TrendingUp, new_month: CalendarDays }[data.value.progressHighlight?.kind] || TrendingUp));
const weeklyGoal = computed(
    () => Number(data.value.plan?.sessionsPerWeek) || 0,
);
const loading = ref(true);
const hasLoaded = ref(false);
const error = ref("");
async function load() {
    loading.value = !hasLoaded.value;
    error.value = "";
    try {
        data.value = (await window.axios.get("/api/student/home", { params: { view: "summary" } })).data;
        hasLoaded.value = true;
        if (!data.value.weekDays?.some(day => day.date === selectedDate.value)) selectToday();
    } catch {
        error.value = "Não conseguimos carregar seus treinos.";
    } finally {
        loading.value = false;
    }
}
useWorkoutExpiry({
    expiresAt: () => data.value.plan?.expiresAt,
    onExpire: () => {
        data.value = { ...data.value, plan: null, activeSession: null,
            planAccess: { ...data.value.planAccess, status: "expired", message: expiredWorkoutMessage } };
    },
    refresh: load,
});
onMounted(load);
</script>

<style scoped>
.student-home-heading { display: flex; min-width: 0; flex: 1; align-items: center; justify-content: space-between; gap: 12px; padding-block: 6px; }
.student-week-days { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; padding-top: 8px; }
.student-week-day { width: 100%; display: flex; min-width: 0; flex-direction: column; align-items: center; gap: 10px; padding: 12px 3px 10px; border-radius: 22px; }
.student-week-label { color: var(--wn-muted); font-size: 10px; font-weight: 500; }
.student-week-date { color: var(--wn-ink); font-size: 16px; font-weight: 500; line-height: 1; }
.student-week-dot { display: block; width: 5px; height: 5px; border-radius: 50%; background: transparent; }
.student-week-dot.has-workout { width: 6px; height: 6px; background: #a3e635; }
.is-completed .student-week-date { font-weight: 800; }
.is-selected { background: white; box-shadow: 0 4px 16px rgb(13 59 46 / 0.08); }
.is-selected .student-week-label, .is-selected .student-week-date { color: #0d3b2e; font-weight: 800; }
.is-future .student-week-date { color: var(--wn-muted); }
.student-week-day:not(:disabled) { cursor: pointer; }
.student-week-day:not(:disabled):hover { background: var(--wn-primary-soft); }
.student-week-day:disabled { cursor: default; }
.is-today:not(.is-selected) .student-week-label { text-decoration: underline; text-underline-offset: 4px; }
.student-hero.student-workout-card { padding: 18px 20px; border-radius: 20px; }
.student-workout-card .student-overline { font-size: 9px; letter-spacing: 0.1em; }
.student-workout-card h3 { margin-top: 6px; font-size: 21px; line-height: 1.2; }
.student-workout-card h3 + p { margin-top: 4px; font-size: 12px; line-height: 1.4; }
.student-workout-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; border-top: 1px solid rgb(255 255 255 / 0.12); margin-block: 12px; padding-top: 10px; }
.student-workout-summary dt { font-size: 10px; color: rgb(255 255 255 / 0.65); }
.student-workout-summary dd { margin-top: 2px; font-size: 18px; font-weight: 700; line-height: 1.3; }
.student-workout-summary dd span { font-size: 10px; font-weight: 400; }
.student-workout-primary, .student-workout-secondary { display: inline-flex; width: 100%; min-height: 44px; align-items: center; justify-content: center; gap: 6px; padding: 10px 8px; border: 1px solid transparent; border-radius: 12px; font-size: 12px; font-weight: 700; line-height: 1.3; text-align: center; }
.student-workout-primary { background: #a3e635; color: #122219; font-size: 14px; }
.student-workout-primary:hover { background: #b2ee51; }
.student-workout-primary:disabled { opacity: 0.65; cursor: wait; }
.student-workout-secondary { background: white; border-color: white; color: #151715; }
.student-workout-secondary:hover { background: #f0f2ed; border-color: #f0f2ed; }
.student-workout-primary svg, .student-workout-secondary svg { flex-shrink: 0; }
.student-progress-highlight { display: flex; align-items: center; gap: 12px; margin-top: 22px; padding: 14px 16px; border: 1px solid var(--wn-line); border-radius: 16px; background: white; }
.student-progress-icon { display: grid; flex-shrink: 0; width: 32px; height: 36px; place-items: center; color: #0d3b2e; }
.student-progress-label { color: var(--wn-muted); font-size: 11px; font-weight: 500; }
.student-progress-message { margin-top: 2px; color: var(--wn-ink); font-size: 14px; font-weight: 600; line-height: 1.5; }
</style>
