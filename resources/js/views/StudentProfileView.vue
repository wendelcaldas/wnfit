<template>
    <StudentShell>
        <template #header><h1 class="font-display text-2xl font-bold tracking-tight">Meu perfil</h1></template>
        <p v-if="loading" class="student-card" role="status">Carregando seu perfil…</p>
        <div v-else-if="error" class="student-error" role="alert">{{ error }} <button class="underline" @click="load">Tentar novamente</button></div>
        <template v-else>
            <section class="student-hero student-profile-card" aria-label="Seu perfil">
                <div class="student-profile-identity">
                    <button type="button" class="student-profile-photo" :disabled="uploading" :aria-label="profile.photoUrl ? 'Alterar foto de perfil' : 'Adicionar foto de perfil'" @click="photoInput?.click()">
                        <img v-if="profile.photoUrl && !photoFailed" :src="profile.photoUrl" :alt="'Foto de ' + profile.name" @error="photoFailed = true" />
                        <span v-else class="student-profile-initials">{{ initials }}</span>
                        <span class="student-profile-camera"><Camera :size="14" aria-hidden="true" /></span>
                    </button>
                    <input ref="photoInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Selecionar foto de perfil" @change="uploadPhoto" />
                    <div class="min-w-0">
                        <h2 class="font-display text-2xl font-bold break-words">{{ profile.name }}</h2>
                        <p class="mt-1 text-xs text-white/60">@{{ profile.username }}</p>
                        <button type="button" class="mt-2 text-xs font-semibold text-lime-300" :disabled="uploading" @click="photoInput?.click()">{{ uploading ? 'Salvando foto…' : profile.photoUrl ? 'Alterar foto' : 'Adicionar foto' }}</button>
                    </div>
                </div>
                <p v-if="photoError" role="alert" class="mt-3 text-xs text-white">{{ photoError }}</p>
                <dl class="student-profile-info">
                    <div><dt>Academia / Studio</dt><dd>{{ profile.organization || 'Não informado' }}</dd></div>
                    <div><dt>Professor</dt><dd>{{ profile.trainer || 'Não informado' }}</dd></div>
                </dl>
            </section>
            <section class="student-physical-section" aria-labelledby="student-physical-title">
                <h2 id="student-physical-title" class="mb-4 text-lg font-bold">Informações físicas</h2>
                <dl class="student-physical-grid">
                    <div v-for="metric in physicalMetrics" :key="metric.key" class="student-physical-card">
                        <dt>{{ metric.label }}</dt>
                        <dd v-if="metric.value !== null && metric.value !== undefined">{{ formatNumber(metric.value) }}<span>{{ metric.unit }}</span></dd>
                        <dd v-else class="student-physical-empty">Não informado</dd>
                    </div>
                </dl>
                <p class="student-physical-note">IMC calculado a partir do peso e da altura exibidos.</p>
            </section>
            <StudentAchievements :progress="achievementProgress" />
            <RouterLink to="/aluno/senha" class="student-profile-account mt-6"><KeyRound :size="18" aria-hidden="true" /><span>Alterar minha senha</span><ChevronRight :size="16" class="ml-auto" aria-hidden="true" /></RouterLink>
        </template>
        <p v-if="logoutError" class="student-error mt-4" role="alert">{{ logoutError }}</p>
        <button type="button" class="student-profile-account mt-3 w-full text-rose-700" :disabled="loggingOut" @click="logout"><LogOut :size="18" aria-hidden="true" /><span>{{ loggingOut ? 'Saindo…' : 'Sair da conta' }}</span></button>
    </StudentShell>
</template>
<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { Camera, ChevronRight, KeyRound, LogOut } from 'lucide-vue-next';
import StudentShell from '../components/StudentShell.vue';
import StudentAchievements from '../components/StudentAchievements.vue';
import { useStudentAuthStore } from '../stores/studentAuth';
const auth = useStudentAuthStore();
const router = useRouter();
const profile = ref({});
const achievementProgress = ref({});
const loading = ref(true);
const error = ref('');
const loggingOut = ref(false);
const logoutError = ref('');
const photoInput = ref(null);
const uploading = ref(false);
const photoError = ref('');
const photoFailed = ref(false);
const physicalMetrics = computed(() => {
    const weight = profile.value.measurements?.weight?.value;
    const height = profile.value.measurements?.height?.value;
    const bmi = weight > 0 && height > 0 ? Math.round(weight / ((height / 100) ** 2) * 10) / 10 : null;
    return [
        { key: 'weight', label: 'Peso', unit: 'kg', value: weight },
        { key: 'height', label: 'Altura', unit: 'cm', value: height },
        { key: 'bmi', label: 'IMC', unit: '', value: bmi },
    ];
});
const formatNumber = value => Number(value).toLocaleString('pt-BR', { maximumFractionDigits: 1 });
const initials = computed(() => (profile.value.name || '').split(' ').filter(Boolean).slice(0, 2).map(word => word[0]).join(''));
async function load() {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await window.axios.get('/api/student/profile');
        profile.value = data.profile;
        achievementProgress.value = data.achievementProgress;
    } catch { error.value = 'Não conseguimos carregar seu perfil.'; }
    finally { loading.value = false; }
}
async function uploadPhoto(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    photoError.value = '';
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
        photoError.value = 'Escolha uma imagem JPG, PNG ou WebP de até 5 MB.';
        event.target.value = '';
        return;
    }
    uploading.value = true;
    try {
        const form = new FormData();
        form.append('photo', file);
        const { data } = await window.axios.post('/api/student/photo', form);
        profile.value.photoUrl = data.photoUrl;
        photoFailed.value = false;
    } catch (error) { photoError.value = error.response?.data?.errors?.photo?.[0] ?? 'Não foi possível salvar a foto. Tente novamente.'; }
    finally { uploading.value = false; event.target.value = ''; }
}
async function logout() {
    loggingOut.value = true;
    logoutError.value = '';
    try { await auth.logout(); await router.replace('/aluno/entrar'); }
    catch { logoutError.value = 'Não foi possível sair. Tente novamente.'; }
    finally { loggingOut.value = false; }
}
onMounted(load);
</script>
<style scoped>
.student-hero.student-profile-card { padding: 22px; border-radius: 20px; }
.student-profile-identity { display: flex; align-items: center; gap: 16px; }
.student-profile-photo { display: grid; position: relative; flex-shrink: 0; width: 76px; height: 76px; place-items: center; border: 1px solid rgb(255 255 255 / 0.2); border-radius: 22px; background: rgb(255 255 255 / 0.08); }
.student-profile-photo img { width: 100%; height: 100%; border-radius: 21px; object-fit: cover; }
.student-profile-initials { font-size: 23px; font-weight: 700; color: #a3e635; }
.student-profile-camera { position: absolute; right: -5px; bottom: -5px; display: grid; width: 27px; height: 27px; place-items: center; border: 3px solid #151715; border-radius: 50%; background: #a3e635; color: #151715; }
.student-profile-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 20px; padding-top: 16px; border-top: 1px solid rgb(255 255 255 / 0.12); }
.student-profile-info dt { color: rgb(255 255 255 / 0.55); font-size: 10px; }
.student-profile-info dd { margin-top: 4px; overflow-wrap: anywhere; font-size: 12px; font-weight: 600; }
.student-profile-account { display: flex; align-items: center; gap: 12px; min-height: 48px; padding: 14px 16px; border: 1px solid var(--wn-line); border-radius: 14px; background: white; font-size: 13px; font-weight: 600; text-align: left; }
@media(max-width: 360px) { .student-hero.student-profile-card { padding: 18px; } .student-profile-photo { width: 64px; height: 64px; } }
.student-physical-section { margin-top: 26px; }
.student-physical-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.student-physical-card { min-width: 0; padding: 12px; border: 1px solid var(--wn-line); border-radius: 16px; background: white; }
.student-physical-card dt { color: var(--wn-muted); font-size: 10px; line-height: 1.3; }
.student-physical-card dd { color: var(--wn-ink); font-size: 21px; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; }
.student-physical-card dd span { margin-left: 3px; font-size: 10px; font-weight: 500; color: var(--wn-muted); }
.student-physical-card .student-physical-empty { font-size: 12px; font-weight: 500; }
.student-physical-note { margin-top: 8px; color: var(--wn-muted); font-size: 10px; }
@media(max-width: 360px) { .student-physical-card { padding: 12px 9px; } .student-physical-card dd { font-size: 19px; } }
</style>
