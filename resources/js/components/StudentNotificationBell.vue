<template>
    <button type="button" class="student-notification-trigger" aria-label="Abrir notificações" aria-haspopup="dialog" @click="open">
        <Bell :size="21" :stroke-width="1.7" aria-hidden="true" />
    </button>
    <Teleport to="body">
        <dialog ref="panel" class="student-notification-panel" aria-label="Notificações" @click="closeOnBackdrop">
            <div class="student-notification-body">
                <div class="student-notification-heading">
                    <h2 class="font-display text-lg font-bold">Notificações</h2>
                    <button type="button" class="student-notification-close" aria-label="Fechar notificações" autofocus @click="panel?.close()"><X :size="19" aria-hidden="true" /></button>
                </div>
                <div class="student-notification-empty">
                    <span class="student-notification-empty-icon"><Bell :size="25" :stroke-width="1.5" aria-hidden="true" /></span>
                    <p>Nenhuma notificação por enquanto.</p>
                </div>
            </div>
        </dialog>
    </Teleport>
</template>
<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Bell, X } from 'lucide-vue-next';
const panel = ref(null);
function open() { if (!panel.value?.open) panel.value?.showModal(); }
function closeOnBackdrop(event) { if (event.target === panel.value) panel.value?.close(); }
onBeforeUnmount(() => panel.value?.close());
</script>
<style scoped>
.student-notification-trigger { display: grid; flex-shrink: 0; width: 44px; height: 44px; margin-left: auto; place-items: center; border: 1px solid var(--wn-line); border-radius: 50%; background: white; color: var(--wn-ink); }
.student-notification-trigger:hover { background: var(--wn-primary-soft); }
.student-notification-trigger:focus-visible, .student-notification-close:focus-visible { outline: 2px solid var(--wn-primary-strong); outline-offset: 3px; }
.student-notification-panel { width: min(380px, calc(100vw - 32px)); max-height: calc(100dvh - 96px); margin: max(76px, env(safe-area-inset-top, 0px)) auto auto; padding: 0; overflow-y: auto; border: 1px solid var(--wn-line); border-radius: 20px; background: white; color: var(--wn-ink); box-shadow: 0 20px 60px rgb(13 59 46 / 0.15); }
.student-notification-panel::backdrop { background: rgb(21 23 21 / 0.25); }
.student-notification-body { padding: 18px; }
.student-notification-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.student-notification-close { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 50%; color: var(--wn-muted); }
.student-notification-close:hover { background: var(--wn-primary-soft); }
.student-notification-empty { display: flex; flex-direction: column; align-items: center; gap: 16px; padding: 28px 10px 34px; color: var(--wn-muted); font-size: 13px; text-align: center; }
.student-notification-empty-icon { display: grid; width: 58px; height: 58px; place-items: center; border-radius: 50%; background: #f2f5ed; color: #64735c; }
</style>
