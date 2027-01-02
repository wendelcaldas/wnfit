<template>
    <StudentShell>
        <template #header><h1 class="font-display text-lg font-bold tracking-tight">Meu treino</h1></template>
        <div class="student-session">
            <RouterLink
                to="/aluno/treinos"
                class="inline-flex items-center gap-2 text-sm text-[var(--wn-muted)]"
                ><ArrowLeft :size="16" />Meus treinos</RouterLink
            >
            <p v-if="loading" class="student-card mt-5">
                Carregando sua sessão…
            </p>
            <template v-else-if="accessBlocked">
                <WorkoutAvailabilityNotice :access="blockedAccess" class="mt-6" />
                <RouterLink to="/aluno/treinos" class="btn-secondary mt-5">Ver meus treinos</RouterLink>
            </template>
            <p v-else-if="!session" class="student-error mt-5" role="alert">
                {{ error }}
                <button class="underline" @click="load">
                    Tentar novamente
                </button>
            </p>
            <section v-else-if="session.status === 'completed' && !showCompletedDetails" class="session-completion" aria-labelledby="completion-title">
                <span class="completion-icon" aria-hidden="true"><Check :size="30" /></span>
                <p class="completion-kicker">TREINO REGISTRADO</p>
                <h2 id="completion-title" ref="completionHeading" tabindex="-1">{{ done === total ? 'Treino feito. Mais um passo seu!' : 'Cada passo conta.' }}</h2>
                <p class="completion-message">{{ done === total ? 'Você reservou um tempo para cuidar de você. Valorize essa conquista.' : 'Seu esforço ficou registrado. Continue construindo sua evolução, no seu ritmo.' }}</p>
                <div class="completion-workout"><strong>{{ session.snapshot.name }}</strong><span>{{ session.snapshot.focus || session.snapshot.planName }}</span></div>
                <dl class="completion-stats">
                    <div><dt>Séries feitas</dt><dd>{{ done }}<small> / {{ total }}</small></dd></div>
                    <div><dt>Exercícios completos</dt><dd>{{ completedExercises }}<small> / {{ rows.length }}</small></dd></div>
                    <div v-if="elapsedMinutes !== null"><dt>Tempo decorrido</dt><dd>{{ elapsedMinutes < 1 ? '< 1' : elapsedMinutes }}<small> min</small></dd></div>
                </dl>
                <p v-if="done < total" class="completion-note">Você registrou parte da ficha. As séries que ficaram pendentes não foram marcadas como feitas.</p>
                <p class="completion-saved"><Check :size="15" aria-hidden="true" />Seu treino está salvo. Seu professor pode acompanhar.</p>
                <RouterLink to="/aluno/inicio" class="completion-primary">Voltar para o início<ArrowRight :size="18" aria-hidden="true" /></RouterLink>
                <WorkoutShareButton :name="session.snapshot.name" :done="done" :total="total" :exercises="completedExercises" :total-exercises="rows.length" :minutes="elapsedMinutes" :finished-at="session.finished_at" />
                <button type="button" class="completion-secondary" @click="showCompletedDetails = true">Ver detalhes do treino</button>
            </section>
            <template v-else>
                <button v-if="session.status === 'completed'" type="button" class="completion-secondary" @click="showCompletedDetails = false">Voltar ao resumo</button>
                <div class="mt-6">
                    <span class="student-overline">{{
                        editable ? "SEU MOMENTO" : "TREINO CONCLUÍDO"
                    }}</span>
                    <h2 class="mt-2 font-display text-2xl font-bold">
                        {{ session.snapshot.name }}
                    </h2>
                    <p class="mt-2 text-sm text-[var(--wn-muted)]">
                        {{
                            session.snapshot.focus || session.snapshot.planName
                        }}
                    </p>
                </div>
                <div class="student-session-progress">
                    <div
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <strong>{{ done }} de {{ total }} séries</strong
                        ><span
                            role="status"
                            :class="
                                error
                                    ? 'text-rose-700'
                                    : 'text-[var(--wn-muted)]'
                            "
                            ><Check
                                v-if="!error && !saving && !dirty"
                                :size="15"
                                aria-hidden="true"
                            />{{
                                error
                                    ? "Não salvo"
                                    : saving
                                      ? "Salvando…"
                                      : dirty
                                        ? "Alterações pendentes"
                                        : "Salvo"
                            }}</span
                        >
                    </div>
                    <div
                        class="mt-3 h-2 overflow-hidden rounded-full bg-[var(--wn-line)]"
                    >
                        <div
                            class="h-full bg-[var(--wn-primary-strong)] transition-all"
                            :style="{
                                width: `${total ? (done / total) * 100 : 0}%`,
                            }"
                        ></div>
                    </div>
                <div
                    v-if="editable && remaining > 0"
                    class="student-rest"
                    role="status"
                >
                    <Timer :size="17" aria-hidden="true" />
                    <span class="student-rest-label">Descanso</span>
                    <strong class="student-rest-time">{{ restTime }}</strong>
                    <button
                        class="ml-auto text-sm font-semibold"
                        @click="stopTimer"
                    >
                        Pular
                    </button>
                </div>
                </div>
                <p v-if="error" class="student-error mt-4" role="alert">
                    {{ error }}
                    <button
                        v-if="conflict"
                        class="font-bold underline"
                        @click="reloadSaved"
                    >
                        Carregar registro salvo</button
                    ><button v-else class="font-bold underline" @click="flush">
                        Tentar salvar
                    </button>
                </p>
                <div class="session-exercise-list">
                    <article
                        v-for="(exercise, ei) in session.snapshot.exercises"
                        :key="ei"
                        class="student-card session-exercise-card"
                    >
                        <SessionExerciseHeader :exercise="exercise" :number="ei + 1" />
                        <div class="student-set-heading">
                            <span>Série</span><span>Carga (kg)</span
                            ><span>Reps</span
                            ><span class="sr-only">Concluir</span>
                        </div>
                        <div
                            v-for="(row, si) in rows[ei]"
                            :key="si"
                            class="student-set-row"
                            :class="{ done: row.done }"
                        >
                            <span class="text-center text-sm font-bold">{{
                                si + 1
                            }}</span
                            ><input
                                :value="row.load"
                                :disabled="!editable || finishing"
                                :aria-label="`Carga de ${exercise.name}, série ${si + 1}`"
                                class="form-control"
                                type="text"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="0"
                                maxlength="9"
                                @input="numericInput($event, row, 'load')"
                            /><input
                                :value="row.repetitions"
                                :disabled="!editable || finishing"
                                :aria-label="`Repetições de ${exercise.name}, série ${si + 1}`"
                                class="form-control"
                                type="text"
                                pattern="[0-9]*"
                                maxlength="4"
                                autocomplete="off"
                                inputmode="numeric"
                                :placeholder="exercise.repetitions"
                                @input="numericInput($event, row, 'repetitions')"
                            /><button
                                class="student-set-check"
                                :disabled="!editable || finishing || (!row.done && !canCompleteSet(row, ei, si))"
                                :title="!row.done && !canCompleteSet(row, ei, si) ? 'Preencha a carga e as repetições desta série ou da primeira' : undefined"
                                :aria-pressed="row.done"
                                :aria-label="`${row.done ? 'Desmarcar' : 'Concluir'} série ${si + 1} de ${exercise.name}`"
                                @click="toggle(row, exercise, ei, si)"
                            >
                                <Check :size="20" />
                            </button>
                        </div>
                    </article>
                </div>
                <div v-if="editable" class="student-session-actions">
                    <button
                        class="btn-primary mt-6 w-full justify-center"
                        :disabled="finishing || !done"
                        @click="confirmFinish = true"
                    >
                        <Check :size="18" />Finalizar treino</button
                    ><button
                        class="mt-5 w-full text-sm text-[var(--wn-muted)]"
                        @click="confirmAbandon = true"
                    >
                        Encerrar sem concluir
                    </button>
                </div>
                <div
                    v-if="confirmFinish || confirmAbandon"
                    class="student-modal-backdrop"
                    @click.self="closeDialog"
                >
                    <section
                        class="student-card w-full max-w-sm !p-6"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="finish-title"
                    >
                        <h2 id="finish-title" class="text-xl font-bold">
                            {{
                                confirmAbandon
                                    ? "Encerrar esta sessão?"
                                    : done === total
                                      ? "Treino concluído!"
                                      : "Finalizar com séries pendentes?"
                            }}
                        </h2>
                        <p
                            class="mt-3 text-sm leading-6 text-[var(--wn-muted)]"
                        >
                            {{
                                confirmAbandon
                                    ? "As séries registradas serão preservadas, mas esta sessão não contará como um treino concluído."
                                    : `Você realizou ${done} de ${total} séries. Seu registro será salvo no histórico.`
                            }}
                        </p>
                        <ActionFeedback :message="error" type="error" />
                        <button
                            class="btn-primary mt-5 w-full justify-center"
                            :disabled="finishing"
                            @click="finish(confirmAbandon)"
                        >
                            {{
                                finishing
                                    ? "Salvando…"
                                    : confirmAbandon
                                      ? "Encerrar sessão"
                                      : "Salvar e concluir"
                            }}</button
                        ><button
                            class="btn-secondary mt-3 w-full justify-center"
                            :disabled="finishing"
                            @click="closeDialog"
                        >
                            Continuar treinando
                        </button>
                    </section>
                </div>
            </template>
        </div>
    </StudentShell>
</template>
<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from "vue";
import {
    onBeforeRouteLeave,
    RouterLink,
    useRoute,
    useRouter,
} from "vue-router";
import { ArrowLeft, ArrowRight, Check, Timer } from "lucide-vue-next";
import StudentShell from "../components/StudentShell.vue";
import SessionExerciseHeader from "../components/SessionExerciseHeader.vue";
import WorkoutShareButton from "../components/WorkoutShareButton.vue";
import WorkoutAvailabilityNotice from "../components/WorkoutAvailabilityNotice.vue";
import { useWorkoutExpiry, expiredWorkoutMessage } from "../composables/useWorkoutExpiry";
const route = useRoute();
const router = useRouter();
const session = ref(null);
const showCompletedDetails = ref(false);
const completionHeading = ref(null);
const completedExercises = computed(() => rows.value.filter(list => list.length > 0 && list.every(row => row.done)).length);
const elapsedMinutes = computed(() => {
    const start = Date.parse(session.value?.started_at), end = Date.parse(session.value?.finished_at);
    return Number.isFinite(start) && Number.isFinite(end) ? Math.max(0, Math.floor((end - start) / 60000)) : null;
});
const rows = ref([]);
function numericInput(event, row, field) {
    let value = event.target.value;
    if (field === 'load') {
        value = value.replace(/[^0-9.,]/g, '').replace('.', ',');
        const [whole, ...fraction] = value.split(',');
        value = whole.slice(0, 6) + (fraction.length ? ',' + fraction.join('').slice(0, 2) : '');
        if (value.startsWith(',')) value = '0' + value;
    } else {
        value = value.replace(/\D/g, '');
        if (value) value = String(Math.min(1000, Number(value)));
    }
    event.target.value = value;
    row[field] = value;
    changed();
}
const restTime = computed(
    () =>
        `${String(Math.floor(remaining.value / 60)).padStart(2, "0")}:${String(remaining.value % 60).padStart(2, "0")}`,
);
const loading = ref(true);
const error = ref("");
const accessBlocked = ref(false);
const blockedAccess = ref(null);
const dirty = ref(false);
const saving = ref(false);
const finishing = ref(false);
const conflict = ref(false);
const confirmFinish = ref(false);
const confirmAbandon = ref(false);
const editable = computed(() => !accessBlocked.value && session.value?.status === "in_progress");
const done = computed(() => rows.value.flat().filter((row) => row.done).length);
const total = computed(() => rows.value.flat().length);
let saveTimer;
let inflight = null;
const remaining = ref(0);
let restDeadline = 0;
let ticker;
const timerKey = `wnfit-rest-${route.params.id}`;
const payload = () =>
    rows.value.flatMap((list, exerciseIndex) =>
        list.map((row, setIndex) => ({
            exerciseIndex,
            setIndex,
            done: row.done,
            load: row.load || null,
            repetitions:
                row.repetitions === "" || row.repetitions == null
                    ? null
                    : Number(row.repetitions),
        })),
    );
async function load() {
    loading.value = true;
    error.value = "";
    try {
        session.value = (
            await window.axios.get(`/api/student/sessions/${route.params.id}`)
        ).data.session;
        dirty.value = false;
        conflict.value = false;
        rows.value = session.value.snapshot.exercises.map((exercise, ei) =>
            Array.from({ length: exercise.sets }, (_, si) => {
                const previous = session.value.progress.find(
                    (p) => p.exerciseIndex === ei && p.setIndex === si,
                );
                return {
                    done: previous?.done ?? false,
                    load: previous?.load ?? "",
                    repetitions: previous?.repetitions ?? "",
                };
            }),
        );
    } catch (e) {
        if (e.response?.data?.code === "workout_unavailable") {
            blockWorkout(e.response.data.planAccess);
        } else {
            error.value = "Não foi possível carregar esta sessão.";
        }
    } finally {
        loading.value = false;
    }
}
function blockWorkout(access) {
    accessBlocked.value = true;
    blockedAccess.value = access;
    clearTimeout(saveTimer);
    dirty.value = false;
    session.value = null;
    rows.value = [];
    error.value = "";
    stopTimer();
    closeDialog();
}
async function checkAccess() {
    if (!editable.value) return;
    try {
        const { data } = await window.axios.get(`/api/student/sessions/${route.params.id}`);
        if (session.value && !accessBlocked.value) {
            session.value.expiresAt = data.session.expiresAt;
            session.value.planAccess = data.session.planAccess;
        }
    } catch (e) {
        if (e.response?.data?.code === "workout_unavailable") blockWorkout(e.response.data.planAccess);
    }
}
function reloadSaved() {
    if (
        window.confirm(
            "Carregar o registro salvo? Suas alterações pendentes nesta tela serão descartadas.",
        )
    ) {
        clearTimeout(saveTimer);
        load();
    }
}
function changed() {
    dirty.value = true;
    clearTimeout(saveTimer);
    saveTimer = setTimeout(flush, 600);
}
function setValues(row, exerciseIndex, setIndex) {
    const first = setIndex > 0 ? rows.value[exerciseIndex]?.[0] : null;
    const empty = value => value == null || String(value).trim() === '';
    return {
        load: empty(row.load) && first ? first.load : row.load,
        repetitions: empty(row.repetitions) && first ? first.repetitions : row.repetitions,
    };
}
function canCompleteSet(row, exerciseIndex, setIndex) {
    const values = setValues(row, exerciseIndex, setIndex);
    const load = String(values.load ?? '').trim().replace(',', '.');
    const reps = String(values.repetitions ?? '').trim();
    return load !== '' && Number.isFinite(Number(load)) && Number(load) >= 0
        && reps !== '' && Number.isInteger(Number(reps)) && Number(reps) > 0 && Number(reps) <= 1000;
}
function toggle(row, exercise, exerciseIndex, setIndex) {
    if (!editable.value || finishing.value || (!row.done && !canCompleteSet(row, exerciseIndex, setIndex))) return;
    if (!row.done) Object.assign(row, setValues(row, exerciseIndex, setIndex));
    row.done = !row.done;
    if (row.done && exercise.restSeconds > 0) {
        restDeadline = Date.now() + exercise.restSeconds * 1000;
        sessionStorage.setItem(timerKey, String(restDeadline));
        tick();
    }
    changed();
}
function tick() {
    remaining.value = Math.max(
        0,
        Math.ceil((restDeadline - Date.now()) / 1000),
    );
}
function stopTimer() {
    restDeadline = 0;
    sessionStorage.removeItem(timerKey);
    tick();
}
async function flush() {
    clearTimeout(saveTimer);
    if (inflight) {
        await inflight;
        if (!error.value && dirty.value) return flush();
        return !error.value;
    }
    if (!dirty.value || !editable.value) return !error.value;
    saving.value = true;
    error.value = "";
    dirty.value = false;
    const body = { progress: payload(), revision: session.value.revision };
    inflight = window.axios
        .patch(`/api/student/sessions/${session.value.id}`, body)
        .then(({ data }) => {
            if (accessBlocked.value || !session.value) return false;
            session.value.revision = data.session.revision;
            return true;
        })
        .catch((e) => {
            if (e.response?.data?.code === "workout_unavailable") {
                blockWorkout(e.response.data.planAccess);
                return false;
            }
            if (accessBlocked.value) return false;
            dirty.value = true;
            conflict.value = e.response?.status === 409;
            error.value = conflict.value
                ? e.response.data.message
                : "Não conseguimos salvar. Mantenha esta página aberta e tente novamente.";
            return false;
        });
    const success = await inflight;
    inflight = null;
    saving.value = false;
    if (success && dirty.value) return flush();
    return success;
}
function closeDialog() {
    confirmFinish.value = false;
    confirmAbandon.value = false;
}
async function finish(abandon) {
    finishing.value = true;
    try {
        if (!(await flush())) return;
        session.value = (
            await window.axios.patch(
                `/api/student/sessions/${session.value.id}`,
                {
                    progress: payload(),
                    revision: session.value.revision,
                    finish: !abandon,
                    abandon,
                },
            )
        ).data.session;
        dirty.value = false;
        stopTimer();
        closeDialog();
        if (abandon) router.replace("/aluno/treinos");
        else {
            showCompletedDetails.value = false;
            await nextTick();
            window.scrollTo({ top: 0, behavior: 'instant' });
            completionHeading.value?.focus({ preventScroll: true });
        }
    } catch (e) {
        if (e.response?.data?.code === "workout_unavailable") {
            blockWorkout(e.response.data.planAccess);
        } else {
            error.value = e.response?.data?.message ?? "Não foi possível concluir. Tente novamente.";
        }
    } finally {
        finishing.value = false;
    }
}
function beforeUnload(event) {
    if (!accessBlocked.value && (dirty.value || saving.value)) {
        event.preventDefault();
        event.returnValue = "";
    }
}
onBeforeRouteLeave(async () => {
    if (accessBlocked.value) return true;
    if (!dirty.value && !saving.value) return true;
    return (
        (await flush()) ||
        window.confirm(
            "Existem alterações não salvas. Deseja sair mesmo assim?",
        )
    );
});
useWorkoutExpiry({
    expiresAt: () => editable.value ? session.value?.expiresAt : null,
    onExpire: () => blockWorkout({ ...session.value?.planAccess, status: "expired", message: expiredWorkoutMessage }),
    refresh: checkAccess,
});
onMounted(() => {
    load();
    restDeadline = Number(sessionStorage.getItem(timerKey)) || 0;
    tick();
    ticker = setInterval(tick, 1000);
    window.addEventListener("beforeunload", beforeUnload);
});
onUnmounted(() => {
    clearTimeout(saveTimer);
    clearInterval(ticker);
    window.removeEventListener("beforeunload", beforeUnload);
});
</script>
<style scoped>
.session-completion { margin-top: 24px; text-align: center; }
.completion-icon { display: grid; place-items: center; width: 68px; height: 68px; margin: 0 auto 20px; border: 7px solid #eef6e0; border-radius: 50%; background: #a3e635; color: #244422; }
.completion-kicker { font-size: 10px; font-weight: 700; letter-spacing: 1.3px; color: #4c712b; }
.session-completion h2 { margin: 10px auto 0; max-width: 340px; font-size: 28px; font-weight: 750; line-height: 1.15; letter-spacing: -.6px; }
.completion-message { max-width: 340px; margin: 14px auto 0; font-size: 13px; line-height: 1.7; color: var(--wn-muted); }
.completion-workout { display: grid; gap: 5px; margin-top: 24px; }
.completion-workout strong { font-size: 16px; }
.completion-workout span { font-size: 12px; color: var(--wn-muted); }
.completion-stats { display: grid; grid-template-columns: repeat(auto-fit,minmax(85px,1fr)); gap: 8px; margin-top: 18px; padding: 18px 10px; border: 1px solid var(--wn-line); border-radius: 18px; background: #fff; }
.completion-stats dt { font-size: 10px; line-height: 1.5; color: var(--wn-muted); }
.completion-stats dd { margin-top: 8px; font-size: 26px; font-weight: 750; font-variant-numeric: tabular-nums; }
.completion-stats small { font-size: 12px; font-weight: 500; color: var(--wn-muted); }
.completion-note { margin-top: 14px; font-size: 12px; line-height: 1.6; color: var(--wn-muted); }
.completion-saved { display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 20px; font-size: 11px; line-height: 1.6; color: #4c712b; }
.completion-saved svg { flex-shrink: 0; }
.completion-primary { display: flex; align-items: center; justify-content: center; gap: 10px; min-height: 48px; margin-top: 22px; border-radius: 13px; background: #a3e635; color: #162610; font-size: 14px; font-weight: 700; }
.completion-secondary { display: block; min-height: 44px; margin: 8px auto 0; padding: 8px; font-size: 12px; font-weight: 600; color: var(--wn-muted); }
.student-rest { position: static; display: flex; align-items: center; gap: 8px; margin-top: 12px; padding: 4px 10px; border-radius: 12px; }
.student-rest-label { font-size: 12px; font-weight: 600; }
.student-rest-time { display: inline; font-size: 18px; line-height: 1; letter-spacing: 0; }
.student-rest>button { min-height: 44px; padding: 4px 10px; border: 0; font-size: 12px; }
.session-exercise-list { display: grid; gap: 12px; margin-top: 20px; }
.session-exercise-card { padding: 14px!important; border-radius: 16px; }
.session-exercise-card .student-set-heading,.session-exercise-card .student-set-row { display: grid; grid-template-columns: 24px minmax(0,1fr) minmax(0,1fr) 44px; gap: 7px; }
.session-exercise-card .student-set-heading { margin-top: 10px; padding: 6px 0; border-top: 1px solid var(--wn-line); font-size: 10px; }
.session-exercise-card .student-set-row { padding: 2px 0; margin-top: 2px; min-height: 48px; }
.session-exercise-card .student-set-row .form-control { min-height: 44px; height: 44px; padding: 6px; font-size: 16px; border-radius: 8px; }
.session-exercise-card .student-set-check { width: 44px; height: 44px; }
.session-exercise-card .student-set-check:disabled { opacity: .35; cursor: not-allowed; }
</style>
