<template>
    <dialog ref="dialog" class="student-welcome" aria-labelledby="welcome-title" aria-describedby="welcome-description" @cancel.prevent="dismiss" @close="restoreScroll">
        <button type="button" class="welcome-close" aria-label="Fechar mensagem" @click="dismiss"><X :size="20" /></button>
        <AppLogo compact />
        <div class="welcome-year" aria-hidden="true">2027<span>Um novo ano. Juntos.</span></div>
        <h2 id="welcome-title">Feliz 2027!<br />Seguimos juntos.</h2>
        <p id="welcome-description">Por trás de cada evolução, existe um profissional que orienta, motiva e faz a diferença. Obrigado por confiar no WNFit para fazer parte do seu trabalho.</p>
        <p>Em 2027, nosso compromisso é seguir ao seu lado: simplificar sua rotina, ouvir suas ideias e evoluir com você, para que tenha mais tempo para o que importa — seus alunos.</p>
        <p class="welcome-thanks">Que este novo ano traga saúde, boas conquistas e muitas histórias de evolução. Conte com a gente!</p>
        <button type="button" class="welcome-action" @click="dismiss">Vamos juntos <ArrowRight :size="18" aria-hidden="true" /></button>
    </dialog>
</template>
<script setup>
import { onMounted, onBeforeUnmount, ref } from 'vue';
import { ArrowRight, X } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';
import { useAuthStore } from '../stores/auth';
const auth = useAuthStore();
const dialog = ref(null);
let previousOverflow = null;
function restoreScroll() {
    if (previousOverflow !== null) { document.body.style.overflow = previousOverflow; previousOverflow = null; }
}
async function dismiss() {
    dialog.value?.close();
    auth.user.showWelcome2027 = false;
    try { await window.axios.post('/api/welcome-2027/seen'); } catch { /* Show again on a later visit if acknowledgement could not be saved. */ }
}
onMounted(() => {
    if (!auth.user?.showWelcome2027) return;
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    dialog.value.showModal();
});
onBeforeUnmount(restoreScroll);
</script>
<style scoped>
.student-welcome { position: fixed; inset: 0; width: min(420px, calc(100% - 32px)); max-height: calc(100dvh - 48px); margin: auto; padding: 28px; border: 1px solid #e2e8da; border-radius: 24px; background: #fff; color: #18241b; overflow-y: auto; box-shadow: 0 20px 70px #0003; }
.student-welcome::backdrop { background: rgb(10 23 16 / .6); }
.welcome-close { position: absolute; top: 16px; right: 12px; display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; color: #536151; }
.welcome-year { margin: 28px 0 18px; color: #46751d; font-size: 56px; font-weight: 800; letter-spacing: -3px; line-height: 1; }
.welcome-year span { display: block; margin-top: 8px; color: #66725e; font-size: 11px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }
h2 { font-size: 27px; font-weight: 750; line-height: 1.18; letter-spacing: -.8px; }
p { margin-top: 16px; font-size: 14px; line-height: 1.65; color: #536151; }
.welcome-thanks { color: #263e2c; font-weight: 500; }
.welcome-action { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 48px; margin-top: 24px; border-radius: 14px; background: #a3e635; color: #142810; font-size: 15px; font-weight: 750; }
button:focus-visible { outline: 2px solid #46751d; outline-offset: 3px; }
@media (max-height: 660px) { .student-welcome { padding: 22px; } .welcome-year { margin-top: 20px; font-size: 44px; } p { margin-top: 12px; } }
</style>
