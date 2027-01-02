<template>
    <StudentShell>
        <template #header>
            <div><h1 class="font-display text-lg font-bold tracking-tight">Meus treinos</h1><p class="mt-1 text-xs text-[var(--wn-muted)]">Sua ficha, no seu ritmo.</p></div>
        </template>
        <p v-if="loading" class="student-card" role="status">Carregando sua ficha…</p>
        <div v-else-if="error" class="student-error" role="alert">{{ error }} <button class="underline" @click="load">Tentar novamente</button></div>
        <template v-else>
            <RouterLink v-if="data.activeSession" :to="`/aluno/sessao/${data.activeSession.id}`" class="workout-resume">
                <span><small>EM ANDAMENTO</small><strong>{{ data.activeSession.snapshot.name }}</strong><span>Continue de onde parou</span></span><ArrowRight :size="20" aria-hidden="true" />
            </RouterLink>
            <section v-if="data.plan" aria-labelledby="workout-plan-title">
                <div class="workout-plan">
                    <div class="workout-plan-heading"><span class="workout-kicker">SUA FICHA</span><span class="workout-status">Vigente</span></div>
                    <h2 id="workout-plan-title">{{ data.plan.name }}</h2>
                    <p class="workout-objective" v-if="data.plan.objective">{{ data.plan.objective }}</p>
                    <div class="workout-plan-meta"><span>{{ data.plan.sessionsPerWeek }}x por semana</span><span v-if="data.plan.endsOn">Até {{ date(data.plan.endsOn) }}</span></div>
                    <details v-if="data.plan.author || data.plan.description" class="workout-plan-details"><summary>Sobre a ficha</summary><p v-if="data.plan.author">Preparada por {{ data.plan.author }}</p><p v-if="data.plan.description">{{ data.plan.description }}</p></details>
                </div>
                <div class="workout-section-heading"><h2>Escolha seu treino</h2><span>{{ data.plan.days.length }} divisões</span></div>
                <div class="workout-days" aria-label="Divisões do treino">
                    <button v-for="(option, index) in data.plan.days" :key="index" type="button" :aria-pressed="activeDay === index" class="workout-day" :class="{ active: activeDay === index }" @click="activeDay = index">
                        <strong>{{ option.name }}</strong><span>{{ option.exercises.length }} exercícios</span>
                    </button>
                </div>
                <template v-if="day">
                    <div class="workout-day-summary">
                        <div><span class="workout-kicker">{{ day.name }}</span><h3>{{ day.focus || 'Seu treino' }}</h3><p>{{ day.exercises.length }} exercícios · Siga a ordem e respeite os intervalos.</p></div>
                        <button type="button" class="workout-start" :disabled="busy || !day.exercises.length" @click="start">{{ busy ? 'Preparando…' : data.activeSession ? 'Continuar treino' : `Iniciar ${day.name}` }}<ArrowRight :size="18" aria-hidden="true" /></button>
                    </div>
                    <p v-if="actionError" role="alert" class="student-error mt-3">{{ actionError }}</p>
                    <div class="workout-section-heading"><h2>Exercícios</h2><span>Confira antes de iniciar</span></div>
                    <div class="workout-exercises">
                        <article v-for="(exercise, index) in day.exercises" :key="index" class="workout-exercise">
                            <div class="workout-exercise-heading"><span class="workout-exercise-number">{{ String(index + 1).padStart(2, '0') }}</span><div class="min-w-0"><h4>{{ exercise.name }}</h4><p v-if="exercise.muscleGroup">{{ exercise.muscleGroup }}</p></div></div>
                            <dl class="workout-prescription"><div><dt>Séries × reps</dt><dd>{{ exercise.sets }} × {{ exercise.repetitions }}</dd></div><div><dt>Carga</dt><dd>{{ exercise.load || 'A definir' }}</dd></div><div><dt>Descanso</dt><dd>{{ exercise.restSeconds }}s</dd></div></dl>
                            <WorkoutExerciseInfo :exercise="exercise" />
                        </article>
                    </div>
                </template>
            </section>
            <WorkoutAvailabilityNotice v-else :access="data.planAccess" />
        </template>
    </StudentShell>
</template>
<script setup>
import { computed, onMounted, ref } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { ArrowRight } from "lucide-vue-next";
import StudentShell from "../components/StudentShell.vue";
import WorkoutExerciseInfo from "../components/WorkoutExerciseInfo.vue";
import WorkoutAvailabilityNotice from "../components/WorkoutAvailabilityNotice.vue";
import { useWorkoutExpiry, expiredWorkoutMessage } from "../composables/useWorkoutExpiry";
const router = useRouter();
const data = ref({ history: [] });
const loading = ref(true);
const hasLoaded = ref(false);
const error = ref("");
const actionError = ref("");
const busy = ref(false);
const activeDay = ref(0);
const day = computed(() => data.value.plan?.days[activeDay.value]);
const date = (value) =>
    new Date(
        value.length === 10 ? `${value}T12:00:00` : value,
    ).toLocaleDateString("pt-BR");
async function load() {
    loading.value = !hasLoaded.value;
    error.value = "";
    try {
        const previousAssignment = data.value.plan?.assignmentId;
        data.value = (await window.axios.get("/api/student/home")).data;
        hasLoaded.value = true;
        if (previousAssignment !== data.value.plan?.assignmentId || !data.value.plan) {
            activeDay.value = data.value.activeSession?.day_index ?? data.value.nextDayIndex ?? 0;
        }
    } catch {
        error.value = "Não conseguimos carregar sua ficha.";
    } finally {
        loading.value = false;
    }
}
async function start() {
    busy.value = true;
    actionError.value = "";
    try {
        const { data: result } = await window.axios.post(
            "/api/student/sessions",
            { dayIndex: activeDay.value },
        );
        router.push(`/aluno/sessao/${result.session.id}`);
    } catch (e) {
        if (e.response?.data?.code === "workout_unavailable") {
            data.value = { ...data.value, plan: null, activeSession: null, planAccess: e.response.data.planAccess };
        }
        actionError.value =
            e.response?.data?.message ?? "Não foi possível iniciar o treino.";
    } finally {
        busy.value = false;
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
.workout-plan,.workout-exercise { border: 1px solid var(--wn-line); border-radius: 18px; background: #fff; }
.workout-plan { padding: 18px; }
.workout-plan-heading,.workout-plan-meta,.workout-section-heading,.workout-exercise-heading { display: flex; align-items: center; gap: 12px; }
.workout-plan-heading,.workout-section-heading { justify-content: space-between; }
.workout-kicker { font-size: 10px; font-weight: 700; letter-spacing: 1px; color: var(--wn-muted); }
.workout-status { padding: 4px 9px; border-radius: 8px; background: #eef6e0; color: #365314; font-size: 10px; font-weight: 650; }
.workout-plan h2 { margin-top: 10px; font-size: 20px; font-weight: 750; line-height: 1.3; overflow-wrap: anywhere; }
.workout-objective { margin-top: 5px; font-size: 13px; color: var(--wn-muted); }
.workout-plan-meta { flex-wrap: wrap; margin-top: 14px; font-size: 11px; color: var(--wn-muted); }
.workout-plan-details { margin-top: 14px; border-top: 1px solid var(--wn-line); padding-top: 12px; font-size: 12px; }
.workout-plan-details summary { cursor: pointer; font-weight: 600; min-height: 32px; }
.workout-plan-details p { margin-top: 8px; line-height: 1.7; color: var(--wn-muted); white-space: pre-line; }
.workout-section-heading { margin: 24px 0 12px; }
.workout-section-heading h2 { font-size: 16px; font-weight: 700; }
.workout-section-heading>span { font-size: 10px; color: var(--wn-muted); text-align: right; }
.workout-days { display: flex; gap: 8px; overflow-x: auto; padding: 2px 2px 8px; }
.workout-day { min-width: 104px; flex: 1 0 104px; padding: 12px; text-align: left; border: 1px solid var(--wn-line); border-radius: 13px; background: #fff; }
.workout-day strong,.workout-day span { display: block; }
.workout-day strong { font-size: 13px; overflow-wrap: anywhere; }
.workout-day span { margin-top: 5px; font-size: 10px; color: var(--wn-muted); }
.workout-day.active { border-color: #6b8c43; background: #eef6e0; color: #244422; }
.workout-day-summary { margin-top: 8px; padding: 18px; border-radius: 18px; background: #161c17; color: #fff; }
.workout-day-summary .workout-kicker { color: #bfceba; }
.workout-day-summary h3 { margin-top: 6px; font-size: 20px; line-height: 1.3; font-weight: 700; overflow-wrap: anywhere; }
.workout-day-summary p { margin-top: 7px; font-size: 11px; line-height: 1.6; color: #c2cbbf; }
.workout-start { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 46px; margin-top: 16px; padding: 10px; border-radius: 12px; background: #a3e635; color: #162610; font-size: 14px; font-weight: 700; }
.workout-start:disabled { opacity: .5; }
.workout-exercises { display: grid; gap: 12px; }
.workout-exercise { padding: 16px; }
.workout-exercise-number { display: grid; place-items: center; flex-shrink: 0; width: 34px; height: 34px; border-radius: 10px; background: #f1f5eb; color: #4b6540; font-size: 12px; font-weight: 700; }
.workout-exercise-heading h4 { font-size: 14px; font-weight: 700; overflow-wrap: anywhere; }
.workout-exercise-heading p { margin-top: 3px; font-size: 10px; color: var(--wn-muted); }
.workout-prescription { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 10px; margin-top: 15px; padding-top: 13px; border-top: 1px solid var(--wn-line); }
.workout-prescription dt { font-size: 10px; color: var(--wn-muted); }
.workout-prescription dd { margin-top: 4px; font-size: 12px; line-height: 1.5; font-weight: 650; overflow-wrap: anywhere; }
.workout-resume { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; margin-bottom: 16px; border: 1px solid #d5e4c2; border-radius: 16px; background: #eef6e0; color: #244422; }
.workout-resume small,.workout-resume strong,.workout-resume span>span { display: block; }
.workout-resume small { font-size: 9px; letter-spacing: 1px; }
.workout-resume strong { margin-top: 5px; font-size: 14px; }
.workout-resume span>span { margin-top: 4px; font-size: 11px; }
button:focus-visible,summary:focus-visible,a:focus-visible { outline: 2px solid #6b8c43; outline-offset: 3px; }
</style>
