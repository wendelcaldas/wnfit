<template>
    <div class="session-exercise-heading">
        <button v-if="imageUrl && !imageFailed" type="button" class="session-exercise-thumbnail" :aria-label="`Ampliar demonstração de ${exercise.name}`" @click="open">
            <img :src="imageUrl" :alt="`Demonstração de ${exercise.name}`" width="84" height="70" loading="lazy" decoding="async" @error="imageFailed = true" />
            <span aria-hidden="true"><Expand :size="12" /></span>
        </button>
        <span v-else class="session-exercise-placeholder" aria-hidden="true"><Dumbbell :size="24" /></span>
        <div class="session-exercise-title">
            <span class="session-exercise-order">EXERCÍCIO {{ number }}</span>
            <h2>{{ exercise.name }}</h2>
            <p>{{ exercise.sets }} × {{ exercise.repetitions }} · {{ exercise.restSeconds }}s descanso</p>
            <button v-if="hasDetails" type="button" class="session-exercise-help" @click="open">Como fazer <ChevronRight :size="13" aria-hidden="true" /></button>
        </div>
    </div>
    <dialog ref="dialog" class="session-exercise-dialog" :aria-labelledby="titleId" @close="restoreScroll">
        <header><h2 :id="titleId">{{ exercise.name }}</h2><button type="button" aria-label="Fechar orientações" @click="dialog.close()"><X :size="21" /></button></header>
        <div v-if="opened" class="session-exercise-instructions">
            <img v-if="imageUrl && !imageFailed" :src="imageUrl" :alt="illustration?.alt || `Demonstração de ${exercise.name}`" :width="illustration?.width || 1200" :height="illustration?.height || 800" decoding="async" @error="imageFailed = true" />
            <p v-if="imageFailed" class="session-exercise-image-error">A imagem não carregou. As orientações continuam disponíveis abaixo.</p>
            <section v-if="exercise.instructions"><h3>Como fazer</h3><p>{{ exercise.instructions }}</p></section>
            <section v-if="exercise.notes"><h3>Orientações do professor</h3><p>{{ exercise.notes }}</p></section>
            <section v-if="exercise.safetyNotes"><h3>Cuidados</h3><p>{{ exercise.safetyNotes }}</p></section>
            <a v-if="videoUrl" :href="videoUrl" target="_blank" rel="noopener noreferrer" class="session-exercise-video"><Play :size="16" aria-hidden="true" />Ver vídeo da demonstração</a>
        </div>
    </dialog>
</template>
<script setup>
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue';
import { ChevronRight, Dumbbell, Expand, Play, X } from 'lucide-vue-next';
import library from '../data/exerciseIllustrations.json';
const props = defineProps({ exercise: { type: Object, required: true }, number: Number });
const dialog = ref(null), opened = ref(false), imageFailed = ref(false);
const titleId = 'exercise-help-' + useId();
const illustration = computed(() => props.exercise.custom ? null : library[(props.exercise.name || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase()]);
function safeUrl(value) {
    if (!value) return null;
    try { const url = new URL(value, window.location.origin); return ['https:', 'http:'].includes(url.protocol) ? url.href : null; } catch { return null; }
}
const imageUrl = computed(() => safeUrl(props.exercise.imageUrl || illustration.value?.url));
const videoUrl = computed(() => safeUrl(props.exercise.videoUrl));
const hasDetails = computed(() => imageUrl.value || videoUrl.value || props.exercise.instructions || props.exercise.notes || props.exercise.safetyNotes);
let previousOverflow = null;
function open() {
    opened.value = true;
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    dialog.value.showModal();
}
function restoreScroll() {
    if (previousOverflow !== null) { document.body.style.overflow = previousOverflow; previousOverflow = null; }
}
watch(imageUrl, () => { imageFailed.value = false; });
onBeforeUnmount(restoreScroll);
</script>
<style scoped>
.session-exercise-heading { display: flex; align-items: center; gap: 12px; }
.session-exercise-thumbnail,.session-exercise-placeholder { position: relative; display: grid; place-items: center; width: 84px; height: 74px; flex-shrink: 0; overflow: hidden; border: 1px solid #e5e9df; border-radius: 12px; background: #fff; color: #6b805c; }
.session-exercise-thumbnail img { width: 100%; height: 100%; object-fit: contain; }
.session-exercise-thumbnail>span { position: absolute; right: 3px; bottom: 3px; padding: 3px; border-radius: 5px; background: #edf4e4; color: #365314; }
.session-exercise-title { min-width: 0; flex: 1; }
.session-exercise-order { font-size: 9px; font-weight: 650; letter-spacing: .8px; color: var(--wn-muted); }
.session-exercise-title h2 { margin-top: 3px; font-size: 14px!important; font-weight: 700; line-height: 1.35; overflow-wrap: anywhere; }
.session-exercise-title p { margin-top: 5px; font-size: 11px; line-height: 1.5; color: var(--wn-muted); }
.session-exercise-help { display: inline-flex; align-items: center; gap: 3px; min-height: 32px; font-size: 11px; font-weight: 650; color: #426820; }
.session-exercise-dialog { position: fixed; inset: 0; width: min(620px,calc(100% - 24px)); max-height: calc(100dvh - 32px); margin: auto; padding: 0; border: 1px solid #e2e8db; border-radius: 20px; background: #fff; color: #18241b; overflow-y: auto; }
.session-exercise-dialog::backdrop { background: rgb(10 23 16 / .65); }
.session-exercise-dialog header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #e5e9df; }
.session-exercise-dialog header h2 { font-size: 16px; font-weight: 700; }
.session-exercise-dialog header button { display: grid; place-items: center; width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px; background: #f2f5ee; }
.session-exercise-instructions { padding: 16px; }
.session-exercise-instructions>img { width: 100%; max-height: 45dvh; height: auto; object-fit: contain; border-radius: 12px; }
.session-exercise-instructions section { margin-top: 18px; }
.session-exercise-instructions h3 { font-size: 13px; font-weight: 700; }
.session-exercise-instructions p { margin-top: 6px; font-size: 13px; line-height: 1.75; white-space: pre-line; color: #536151; }
.session-exercise-video { display: flex; align-items: center; gap: 8px; min-height: 44px; margin-top: 18px; color: #426820; font-size: 13px; font-weight: 650; }
button:focus-visible,a:focus-visible { outline: 2px solid #6b8c43; outline-offset: 2px; }
</style>
