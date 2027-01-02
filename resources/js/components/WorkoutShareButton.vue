<template>
    <button type="button" class="workout-share-open" @click="open"><Share2 :size="17" aria-hidden="true" />Compartilhar resultado</button>
    <dialog ref="dialog" class="workout-share-dialog" aria-labelledby="workout-share-title" @close="restoreScroll">
        <header><h2 id="workout-share-title">Seu treino merece esse registro</h2><button type="button" aria-label="Fechar compartilhamento" @click="dialog.close()"><X :size="20" /></button></header>
        <p class="workout-share-description">Uma imagem para celebrar seu esforço. Você escolhe onde publicar.</p>
        <img v-if="imageUrl" :src="imageUrl" alt="Prévia do cartão com as séries, os exercícios completos e o tempo deste treino." width="1080" height="1920" class="workout-share-preview" />
        <p v-else role="status">{{ error || 'Preparando sua imagem…' }}</p>
        <div class="workout-share-actions">
            <button v-if="canShare" type="button" class="workout-share-primary" :disabled="busy || !file" @click="share"><Share2 :size="17" aria-hidden="true" />Compartilhar imagem</button>
            <button type="button" class="workout-share-download" :disabled="!file" @click="download"><Download :size="17" aria-hidden="true" />Salvar imagem</button>
        </div>
        <p class="workout-share-tip">Para os Stories: salve a imagem e selecione-a na galeria do Instagram.</p>
        <p v-if="message" role="status" class="workout-share-tip">{{ message }}</p>
        <p v-if="error && imageUrl" role="alert" class="workout-share-tip">{{ error }}</p>
    </dialog>
</template>
<script setup>
import { onBeforeUnmount, ref, shallowRef } from 'vue';
import { Download, Share2, X } from 'lucide-vue-next';
const props = defineProps({ name: String, done: Number, total: Number, exercises: Number, totalExercises: Number, minutes: Number, finishedAt: String });
const dialog = ref(null), imageUrl = ref(''), file = shallowRef(null), canShare = ref(false), busy = ref(false), error = ref(''), message = ref('');
let previousOverflow = null, disposed = false;
function restoreScroll() {
    if (previousOverflow !== null) { document.body.style.overflow = previousOverflow; previousOverflow = null; }
}
async function open() {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    dialog.value.showModal();
    if (file.value) return;
    try { await prepare(); } catch { error.value = 'Não foi possível preparar a imagem. Feche e tente novamente.'; }
}
async function prepare() {
    error.value = '';
    const canvas = document.createElement('canvas');
    canvas.width = 1080; canvas.height = 1920;
    const ctx = canvas.getContext('2d');
    const text = (value, x, y, size, color = '#ffffff', weight = 600) => {
        ctx.font = `${weight} ${size}px Arial, sans-serif`; ctx.fillStyle = color; ctx.fillText(value, x, y);
    };
    const box = (x, y, w, h, radius, color) => {
        ctx.fillStyle = color; ctx.beginPath(); ctx.roundRect(x, y, w, h, radius); ctx.fill();
    };
    ctx.fillStyle = '#151c17'; ctx.fillRect(0, 0, 1080, 1920);
    box(76, 170, 140, 10, 5, '#a3e635');
    text('WNFit', 76, 265, 62, '#ffffff', 800);
    const date = new Date(props.finishedAt);
    if (!Number.isNaN(date.getTime())) text(date.toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' }), 76, 330, 28, '#b8c8b5', 400);
    text('MAIS UM PASSO', 76, 510, 74, '#ffffff', 800);
    text('POR MIM.', 76, 600, 100, '#a3e635', 800);
    text('Meu treino ficou registrado.', 76, 670, 33, '#c6d0c3', 400);
    const name = props.name || 'Meu treino';
    ctx.font = '700 46px Arial, sans-serif';
    let line = '', lines = [];
    for (const word of name.split(/\s+/)) {
        const candidate = line ? line + ' ' + word : word;
        if (ctx.measureText(candidate).width > 890 && line) { lines.push(line); line = word; } else line = candidate;
    }
    if (line) lines.push(line);
    lines.slice(0, 2).forEach((value, index) => {
        let fitted = value;
        while (ctx.measureText(fitted).width > 880) fitted = fitted.slice(0, -1);
        if (fitted !== value || (index === 1 && lines.length > 2)) fitted = fitted.slice(0, -1) + '…';
        text(fitted, 76, 805 + index * 58, 46, '#ffffff', 700);
    });
    box(76, 940, 928, 420, 36, '#ffffff');
    text('SÉRIES FEITAS', 118, 1015, 23, '#62685f');
    text(`${props.done} / ${props.total}`, 118, 1110, 76, '#18241b', 800);
    text('EXERCÍCIOS COMPLETOS', 118, 1200, 22, '#62685f');
    text(`${props.exercises} / ${props.totalExercises}`, 118, 1290, 65, '#18241b', 800);
    if (props.minutes !== null && props.minutes !== undefined) {
        text('TEMPO DECORRIDO', 590, 1200, 22, '#62685f');
        text(`${props.minutes < 1 ? '< 1' : props.minutes} min`, 590, 1290, 55, '#18241b', 800);
    }
    text('No meu ritmo.', 76, 1515, 43, '#ffffff', 700);
    text('Cada treino conta.', 76, 1575, 43, '#a3e635', 700);
    text('wnfit.com.br', 76, 1740, 31, '#c6d0c3', 400);
    const blob = await new Promise((resolve, reject) => canvas.toBlob(value => value ? resolve(value) : reject(new Error('PNG unavailable')), 'image/png'));
    if (disposed) return;
    file.value = new File([blob], 'meu-treino-wnfit.png', { type: 'image/png' });
    imageUrl.value = URL.createObjectURL(blob);
    canShare.value = Boolean(navigator.canShare?.({ files: [file.value] }));
}
async function share() {
    busy.value = true; error.value = ''; message.value = '';
    try { await navigator.share({ files: [file.value] }); }
    catch (failure) { if (failure.name !== 'AbortError') error.value = 'Não foi possível abrir o compartilhamento. Você pode salvar a imagem e publicar pela galeria.'; }
    finally { busy.value = false; }
}
function download() {
    const link = document.createElement('a'); link.href = imageUrl.value; link.download = 'meu-treino-wnfit.png'; link.click();
    message.value = 'Imagem preparada para salvar. Abra o Instagram e selecione-a na galeria.';
}
onBeforeUnmount(() => { disposed = true; restoreScroll(); if (imageUrl.value) URL.revokeObjectURL(imageUrl.value); });
</script>
<style scoped>
.workout-share-open { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; min-height: 46px; margin-top: 12px; border: 1px solid #ccd6c4; border-radius: 13px; background: #fff; color: #365314; font-size: 13px; font-weight: 650; }
.workout-share-dialog { position: fixed; inset: 0; width: min(440px,calc(100% - 24px)); max-height: calc(100dvh - 32px); margin: auto; padding: 18px; border: 1px solid #e2e8db; border-radius: 20px; background: #fff; color: #18241b; overflow-y: auto; }
.workout-share-dialog::backdrop { background: rgb(10 23 16 / .65); }
header { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
h2 { font-size: 16px; font-weight: 700; line-height: 1.4; }
header button { display: grid; place-items: center; width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px; background: #f2f5ee; }
.workout-share-description,.workout-share-tip { margin-top: 10px; font-size: 12px; line-height: 1.6; color: #62685f; }
.workout-share-preview { display: block; width: auto; max-width: 100%; height: auto; max-height: 45dvh; margin: 16px auto; border-radius: 12px; }
.workout-share-actions { display: grid; gap: 8px; }
.workout-share-actions button { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 46px; border-radius: 12px; font-size: 13px; font-weight: 650; }
.workout-share-primary { background: #a3e635; color: #162610; }
.workout-share-download { border: 1px solid #ccd6c4; color: #365314; }
button:disabled { opacity: .5; }
button:focus-visible { outline: 2px solid #6b8c43; outline-offset: 2px; }
</style>
