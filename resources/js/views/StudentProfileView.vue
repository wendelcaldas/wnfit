<template>
    <StudentShell>
        <h1 class="font-display text-3xl font-bold">Meu perfil</h1>
        <p class="mt-2 mb-7 text-sm text-[var(--wn-muted)]">Suas informações e seu acesso.</p>
        <p v-if="loading" class="student-card" role="status">Carregando seu perfil…</p>
        <div v-else-if="error" class="student-error" role="alert">
            {{ error }} <button class="underline" @click="load">Tentar novamente</button>
        </div>
        <template v-else>
            <section class="student-card">
                <h2 class="text-lg font-bold">Informações pessoais</h2>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div v-for="field in personalFields" :key="field.label" class="min-w-0">
                        <dt class="text-xs text-[var(--wn-muted)]">{{ field.label }}</dt>
                        <dd class="mt-1 break-words text-sm font-semibold">{{ field.value || 'Não informado' }}</dd>
                    </div>
                </dl>
            </section>
            <section class="student-card mt-5">
                <h2 class="text-lg font-bold">Meu acompanhamento</h2>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div v-for="field in trainingFields" :key="field.label" class="min-w-0">
                        <dt class="text-xs text-[var(--wn-muted)]">{{ field.label }}</dt>
                        <dd class="mt-1 break-words text-sm font-semibold">{{ field.value || 'Não informado' }}</dd>
                    </div>
                </dl>
                <p class="mt-6 text-xs leading-5 text-[var(--wn-muted)]">Para atualizar seus dados, fale com a equipe da sua academia ou studio.</p>
            </section>
            <RouterLink to="/aluno/senha" class="student-card mt-5 flex items-center gap-3">
                <KeyRound :size="20" aria-hidden="true" />
                <span class="text-sm font-semibold">Alterar minha senha</span>
                <ChevronRight :size="18" class="ml-auto" aria-hidden="true" />
            </RouterLink>
        </template>
    </StudentShell>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { ChevronRight, KeyRound } from 'lucide-vue-next';
import StudentShell from '../components/StudentShell.vue';

const profile = ref({});
const loading = ref(true);
const error = ref('');
const personalFields = computed(() => [
    { label: 'Nome completo', value: profile.value.name },
    { label: 'Usuário', value: profile.value.username },
    { label: 'E-mail', value: profile.value.email },
    { label: 'Telefone', value: profile.value.phone },
    { label: 'Data de nascimento', value: profile.value.birthDate ? new Date(`${profile.value.birthDate}T12:00:00`).toLocaleDateString('pt-BR') : null },
]);
const trainingFields = computed(() => [
    { label: 'Academia / Studio', value: profile.value.organization },
    { label: 'Professor', value: profile.value.trainer },
    { label: 'Objetivo', value: profile.value.goal },
    { label: 'Modalidade', value: profile.value.modality },
]);
async function load() {
    loading.value = true;
    error.value = '';
    try {
        profile.value = (await window.axios.get('/api/student/profile')).data.profile;
    } catch {
        error.value = 'Não conseguimos carregar seu perfil.';
    } finally {
        loading.value = false;
    }
}
onMounted(load);
</script>
