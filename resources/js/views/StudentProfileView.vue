<template>
    <StudentShell>
        <template #header><h1 class="font-display text-lg font-bold tracking-tight">Meu perfil</h1></template>
        <template #header-actions><StudentAccountMenu /></template>
        <p v-if="loading" class="student-card" role="status">Carregando seu perfil…</p>
        <div v-else-if="error" class="student-error" role="alert">{{ error }} <button class="underline" @click="load">Tentar novamente</button></div>
        <template v-else>
            <section class="student-profile-card" aria-label="Seu perfil">
                <div class="student-profile-identity">
                    <button type="button" class="student-profile-photo" :disabled="uploading" :aria-label="profile.photoUrl ? 'Alterar foto de perfil' : 'Adicionar foto de perfil'" @click="photoInput?.click()">
                        <img v-if="profile.photoUrl && !photoFailed" :src="profile.photoUrl" decoding="async" width="76" height="76" :alt="'Foto de ' + profile.name" @error="photoFailed = true" />
                        <span v-else class="student-profile-initials">{{ initials }}</span>
                        <span class="student-profile-camera"><Camera :size="14" aria-hidden="true" /></span>
                    </button>
                    <input ref="photoInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Selecionar foto de perfil" @change="uploadPhoto" />
                    <div class="min-w-0">
                        <h2 class="font-display text-2xl font-bold break-words">{{ profile.name }}</h2>
                        <p class="mt-1 text-xs text-[var(--wn-muted)]">@{{ profile.username }}</p>
                        <button type="button" class="mt-2 text-xs font-semibold text-[var(--wn-primary-strong)]" :disabled="uploading" @click="photoInput?.click()">{{ uploading ? 'Salvando foto…' : profile.photoUrl ? 'Alterar foto' : 'Adicionar foto' }}</button>
                    </div>
                </div>
                <p v-if="photoError" role="alert" class="mt-3 text-xs text-rose-700">{{ photoError }}</p>
                <dl class="student-profile-info">
                    <div><dt>Academia / Studio</dt><dd>{{ profile.organization || 'Não informado' }}</dd></div>
                    <div><dt>Professor</dt><dd>{{ profile.trainer || 'Não informado' }}</dd></div>
                </dl>
            </section>
            <StudentAchievements :progress="achievementProgress" />
        </template>
    </StudentShell>
</template>
<script setup>
import { computed, onMounted, ref } from 'vue';
import { Camera } from 'lucide-vue-next';
import StudentShell from '../components/StudentShell.vue';
import StudentAchievements from '../components/StudentAchievements.vue';
import StudentAccountMenu from '../components/StudentAccountMenu.vue';
const profile = ref({});
const achievementProgress = ref({});
const loading = ref(true);
const error = ref('');
const photoInput = ref(null);
const uploading = ref(false);
const photoError = ref('');
const photoFailed = ref(false);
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
onMounted(load);
</script>
<style scoped>
.student-profile-card { padding: 22px; border: 1px solid var(--wn-line); border-radius: 20px; background: linear-gradient(135deg, #fff 55%, #edf5e5); color: var(--wn-ink); box-shadow: 0 4px 20px rgb(13 59 46 / 0.025); }
.student-profile-identity { display: flex; align-items: center; gap: 16px; }
.student-profile-photo { display: grid; position: relative; flex: none; width: 76px; height: 76px; padding: 0; box-sizing: border-box; place-items: center; border: 1px solid #dce8d1; border-radius: 22px; background: #eaf3de; }
.student-profile-photo img { position: absolute; inset: 0; display: block; width: 100%; height: 100%; max-width: none; border-radius: inherit; object-fit: cover; object-position: center; }
.student-profile-initials { font-size: 23px; font-weight: 700; color: #0d3b2e; }
.student-profile-camera { position: absolute; right: -5px; bottom: -5px; display: grid; width: 27px; height: 27px; place-items: center; border: 3px solid white; border-radius: 50%; background: #a3e635; color: #151715; }
.student-profile-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--wn-line); }
.student-profile-info dt { color: var(--wn-muted); font-size: 10px; }
.student-profile-info dd { margin-top: 4px; overflow-wrap: anywhere; font-size: 12px; font-weight: 600; }
@media(max-width: 360px) { .student-profile-card { padding: 18px; } .student-profile-photo { width: 64px; height: 64px; } }
</style>
