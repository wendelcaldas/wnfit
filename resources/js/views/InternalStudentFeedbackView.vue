<template>
    <AppShell eyebrow="Interno WNFit" title="Opiniões dos alunos" description="Feedbacks sobre o aplicativo enviados à equipe WNFit.">
        <section class="panel-card">
            <form class="mb-5 flex flex-wrap items-end gap-3" @submit.prevent="load(1)">
                <label class="grid gap-1 text-sm">Resposta<select v-model="sentiment" class="form-control"><option value="">Todas</option><option value="positive">Estou gostando</option><option value="neutral">Mais ou menos</option><option value="negative">Não estou gostando</option></select></label>
                <label class="grid gap-1 text-sm">Situação<select v-model="status" class="form-control"><option value="">Todas</option><option value="new">Novas</option><option value="reviewed">Conferidas</option></select></label>
                <button type="submit" class="btn-primary" :disabled="loading">Filtrar</button>
            </form>
            <p v-if="error" role="alert" class="mb-4 text-sm text-rose-700">{{ error }}</p>
            <p v-if="loading" role="status" class="py-8 text-sm text-[var(--wn-muted)]">Carregando opiniões…</p>
            <p v-else-if="!result.data.length" class="py-8 text-sm text-[var(--wn-muted)]">Nenhuma opinião neste filtro.</p>
            <div v-else class="divide-y divide-[var(--wn-line)]">
                <article v-for="item in result.data" :key="item.id" class="py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><p class="font-semibold">{{ item.studentName || 'Aluno indisponível' }}</p><p class="mt-1 text-xs text-[var(--wn-muted)]">{{ item.organizationName }} · {{ item.createdAt }}</p></div>
                        <span class="rounded-lg bg-[var(--wn-surface-soft)] px-3 py-1 text-xs font-semibold">{{ labels[item.sentiment] || 'Sugestão sem avaliação' }}</span>
                    </div>
                    <p v-if="item.comment" class="mt-4 whitespace-pre-wrap break-words text-sm leading-6">{{ item.comment }}</p>
                    <p v-else class="mt-4 text-xs text-[var(--wn-muted)]">Sem comentário adicional.</p>
                    <button v-if="!item.reviewed" type="button" class="btn-secondary mt-3" :disabled="reviewing === item.id" @click="review(item)">Marcar como conferida</button>
                    <p v-else class="mt-3 text-xs font-semibold text-[var(--wn-primary-strong)]">Conferida pela equipe</p>
                </article>
            </div>
            <nav v-if="result.last_page > 1" aria-label="Páginas de feedback" class="mt-4 flex items-center justify-between gap-3"><button class="btn-secondary" :disabled="loading || result.current_page <= 1" @click="load(result.current_page - 1)">Anterior</button><span class="text-xs">{{ result.current_page }} de {{ result.last_page }}</span><button class="btn-secondary" :disabled="loading || result.current_page >= result.last_page" @click="load(result.current_page + 1)">Próxima</button></nav>
        </section>
    </AppShell>
</template>
<script setup>
import { onMounted, ref } from 'vue';
import AppShell from '../components/AppShell.vue';
const sentiment = ref(''), status = ref(''), error = ref(''), loading = ref(false), reviewing = ref(null);
const result = ref({ data: [], current_page: 1, last_page: 1 });
const labels = { positive: 'Estou gostando', neutral: 'Mais ou menos', negative: 'Não estou gostando' };
async function load(page = 1) {
    loading.value = true; error.value = '';
    try { result.value = (await window.axios.get('/api/internal/student-feedback', { params: { sentiment: sentiment.value || undefined, status: status.value || undefined, page } })).data; }
    catch { error.value = 'Não foi possível carregar as opiniões.'; }
    finally { loading.value = false; }
}
async function review(item) {
    reviewing.value = item.id; error.value = '';
    try { await window.axios.patch('/api/internal/student-feedback/' + item.id + '/review'); item.reviewed = true; }
    catch { error.value = 'Não foi possível marcar como conferida.'; }
    finally { reviewing.value = null; }
}
onMounted(() => load());
</script>
