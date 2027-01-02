<template>
    <section v-if="visible" class="student-feedback" aria-labelledby="student-feedback-title">
        <template v-if="sent">
            <p class="student-feedback-success" role="status"><Check :size="18" aria-hidden="true" />Opinião enviada. Obrigado por ajudar a melhorar o WNFit!</p>
        </template>
        <template v-else>
            <h2 id="student-feedback-title" class="text-base font-bold">Como está sendo usar o WNFit?</h2>
            <p class="mt-1 text-xs leading-5 text-[var(--wn-muted)]">Sua opinião ajuda a melhorar o aplicativo.</p>
            <form @submit.prevent="send">
                <fieldset class="student-feedback-options" :disabled="busy">
                    <legend class="sr-only">Sua experiência com o aplicativo</legend>
                    <label v-for="option in options" :key="option.value">
                        <input v-model="sentiment" type="radio" name="student-app-feedback" :value="option.value" class="sr-only" @change="expanded = true" />
                        <span class="student-feedback-choice" :class="{ selected: sentiment === option.value }"><component :is="option.icon" :size="21" :stroke-width="1.6" aria-hidden="true" /><span>{{ option.label }}</span></span>
                    </label>
                </fieldset>
                <div v-if="expanded" class="mt-4">
                    <label for="student-feedback-comment" class="text-xs font-semibold">O que você gostaria de contar para a gente? <span class="font-normal text-[var(--wn-muted)]">(opcional)</span></label>
                    <textarea id="student-feedback-comment" ref="commentInput" v-model="comment" rows="3" maxlength="400" :disabled="busy" class="student-feedback-textarea" placeholder="Uma sugestão, uma dificuldade ou algo que funcionou bem…"></textarea>
                    <div class="mt-2 flex items-start justify-between gap-3 text-[10px] leading-4 text-[var(--wn-muted)]"><p>A equipe WNFit recebe sua opinião vinculada à sua conta.</p><span class="shrink-0" aria-live="polite">{{ comment.length }} / 400</span></div>
                    <p v-if="error" role="alert" class="mt-2 text-xs text-rose-700">{{ error }}</p>
                    <button type="submit" class="student-feedback-submit" :disabled="busy || (!sentiment && !comment.trim())">{{ busy ? 'Enviando…' : 'Enviar opinião' }}</button>
                </div>
            </form>
            <div class="student-feedback-footer">
                <button v-if="!expanded" type="button" class="student-feedback-suggest" @click="suggest">Quero deixar uma sugestão</button>
                <button v-else-if="sentiment" type="button" class="student-feedback-suggest" :disabled="busy" @click="sentiment = null">Enviar só uma sugestão</button>
                <button type="button" class="student-feedback-later" :disabled="busy" @click="dismiss">Agora não</button>
            </div>
        </template>
    </section>
</template>
<script setup>
import { nextTick, onMounted, ref } from 'vue';
import { Smile, Meh, Frown, Check } from 'lucide-vue-next';
import { useStudentAuthStore } from '../stores/studentAuth';
const auth = useStudentAuthStore();
const visible = ref(false), expanded = ref(false), sent = ref(false), busy = ref(false);
const sentiment = ref(null), comment = ref(''), error = ref(''), commentInput = ref(null);
const options = [{ value: 'positive', label: 'Estou gostando', icon: Smile }, { value: 'neutral', label: 'Mais ou menos', icon: Meh }, { value: 'negative', label: 'Não estou gostando', icon: Frown }];
const dismissalKey = () => 'wnfit-app-feedback-dismissed:' + auth.student?.id;
onMounted(async () => {
    try { if (Number(localStorage.getItem(dismissalKey())) > Date.now()) return; } catch {}
    try { visible.value = (await window.axios.get('/api/student/app-feedback')).data.showPrompt === true; } catch {}
});
async function suggest() { expanded.value = true; await nextTick(); commentInput.value?.focus(); }
function dismiss() {
    try { localStorage.setItem(dismissalKey(), String(new Date().setHours(24, 0, 0, 0))); } catch {}
    visible.value = false;
}
async function send() {
    busy.value = true; error.value = '';
    try {
        await window.axios.post('/api/student/app-feedback', { sentiment: sentiment.value, comment: comment.value.trim() || null });
        sent.value = true;
    } catch (failure) { error.value = Object.values(failure.response?.data?.errors ?? {}).flat()[0] ?? 'Não foi possível enviar. Tente novamente.'; }
    finally { busy.value = false; }
}
</script>
<style scoped>
.student-feedback { margin-top: 22px; padding: 18px; border: 1px solid var(--wn-line); border-radius: 18px; background: white; }
.student-feedback-options { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 16px; }
.student-feedback-choice { display: flex; min-height: 76px; height: 100%; flex-direction: column; align-items: center; justify-content: center; gap: 7px; padding: 9px 5px; border: 1px solid var(--wn-line); border-radius: 12px; color: var(--wn-muted); text-align: center; cursor: pointer; }
.student-feedback-choice span { font-size: 10px; font-weight: 600; line-height: 1.3; }
.student-feedback-choice:hover { background: #f5f8f0; }
.student-feedback-choice.selected { border-color: #6c942e; background: #eef6e0; color: #0d3b2e; }
.student-feedback-options input:focus-visible + span { outline: 2px solid var(--wn-primary-strong); outline-offset: 3px; }
.student-feedback-textarea { display: block; width: 100%; margin-top: 8px; padding: 10px 12px; resize: vertical; border: 1px solid var(--wn-line); border-radius: 12px; background: #fafbf8; font-size: 12px; line-height: 1.5; }
.student-feedback-submit { width: 100%; min-height: 44px; margin-top: 12px; border-radius: 12px; background: #a3e635; color: #0d3b2e; font-size: 12px; font-weight: 700; }
.student-feedback-submit:disabled { opacity: 0.55; cursor: default; }
.student-feedback-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 14px; }
.student-feedback-suggest { min-height: 36px; color: var(--wn-primary-strong); text-align: left; font-size: 10px; font-weight: 600; }
.student-feedback-later { min-height: 36px; margin-left: auto; color: var(--wn-muted); font-size: 10px; }
.student-feedback-success { display: flex; align-items: flex-start; gap: 10px; color: #0d3b2e; font-size: 13px; line-height: 1.5; }
.student-feedback-success svg { flex-shrink: 0; }
</style>
