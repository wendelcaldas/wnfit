<template>
    <div ref="root" class="student-account-menu" @keydown.esc.stop="close(true)" @focusout="onFocusOut">
        <button ref="trigger" type="button" class="student-account-trigger" aria-label="Opções da minha conta" :aria-expanded="open" :aria-controls="panelId" @click="open = !open"><Menu :size="21" :stroke-width="1.7" aria-hidden="true" /></button>
        <nav v-if="open" :id="panelId" class="student-account-dropdown" aria-label="Opções da conta">
            <RouterLink to="/aluno/senha" class="student-account-item" @click="close()"><KeyRound :size="17" aria-hidden="true" /><span>Alterar minha senha</span></RouterLink>
            <button type="button" class="student-account-item student-account-logout" :disabled="busy" @click="logout"><LogOut :size="17" aria-hidden="true" /><span>{{ busy ? 'Saindo…' : 'Sair da conta' }}</span></button>
            <p v-if="error" role="alert" class="student-account-error">{{ error }}</p>
        </nav>
    </div>
</template>
<script setup>
import { onMounted, onBeforeUnmount, ref, useId } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { Menu, KeyRound, LogOut } from 'lucide-vue-next';
import { useStudentAuthStore } from '../stores/studentAuth';
const auth = useStudentAuthStore();
const router = useRouter();
const root = ref(null);
const trigger = ref(null);
const open = ref(false);
const busy = ref(false);
const error = ref('');
const panelId = 'student-account-' + useId();
function close(returnFocus = false) { open.value = false; if (returnFocus) trigger.value?.focus(); }
function outside(event) { if (!root.value?.contains(event.target)) close(); }
function onFocusOut(event) { if (event.relatedTarget && !root.value?.contains(event.relatedTarget)) close(); }
async function logout() {
    busy.value = true;
    error.value = '';
    try { await auth.logout(); close(); await router.replace('/aluno/entrar'); }
    catch { error.value = 'Não foi possível sair. Tente novamente.'; }
    finally { busy.value = false; }
}
onMounted(() => document.addEventListener('pointerdown', outside));
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside));
</script>
<style scoped>
.student-account-menu { position: relative; }
.student-account-trigger { display: grid; width: 44px; height: 44px; place-items: center; border: 1px solid var(--wn-line); border-radius: 50%; background: white; color: var(--wn-ink); }
.student-account-trigger:hover { background: var(--wn-primary-soft); }
.student-account-dropdown { position: absolute; z-index: 40; top: calc(100% + 10px); right: 0; width: min(240px, calc(100vw - 40px)); padding: 6px; border: 1px solid var(--wn-line); border-radius: 16px; background: white; box-shadow: 0 12px 40px rgb(13 59 46 / 0.12); }
.student-account-item { display: flex; width: 100%; min-height: 48px; align-items: center; gap: 10px; padding: 12px; border-radius: 10px; color: var(--wn-ink); font-size: 12px; font-weight: 600; text-align: left; }
.student-account-item:hover { background: var(--wn-primary-soft); }
.student-account-logout { color: #b91c1c; }
.student-account-item:disabled { opacity: 0.6; }
.student-account-error { padding: 8px 12px; color: #b91c1c; font-size: 11px; }
</style>
