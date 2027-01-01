<template>
            <section class="student-achievements" aria-labelledby="student-achievements-title">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 id="student-achievements-title" class="text-lg font-bold">Minhas conquistas</h2>
                    <span class="student-achievement-year">2027<span v-if="progress?.simulation"> · Simulação local</span></span>
                </div>
                <ul class="student-achievement-shelf" aria-label="Conquistas de treinos em 2027">
                    <li v-for="achievement in achievements" :key="achievement.goal" class="student-achievement" :class="{ 'is-unlocked': achievement.unlocked }">
                        <button type="button" class="student-achievement-button" :aria-label="achievement.label + ': ' + (achievement.unlocked ? 'conquistada' : 'bloqueada, ' + achievement.progress + ' de ' + achievement.goal + ' treinos')" :aria-pressed="selectedAchievement === achievement.goal" @click="selectedAchievement = selectedAchievement === achievement.goal ? null : achievement.goal">
                            <span class="student-achievement-medallion"><component :is="achievement.icon" :size="28" :stroke-width="1.6" aria-hidden="true" /><span class="student-achievement-status"><Check v-if="achievement.unlocked" :size="10" aria-hidden="true" /><LockKeyhole v-else :size="10" aria-hidden="true" /></span></span>
                            <span class="student-achievement-name">{{ achievement.label }}</span>
                            <span class="student-achievement-caption">{{ achievement.unlocked ? 'Conquistada' : achievement.progress + ' / ' + achievement.goal }}</span>
                        </button>
                    </li>
                </ul>
                <p v-if="selectedAchievementInfo" class="mt-3 text-xs leading-5 text-[var(--wn-muted)]" role="status">{{ selectedAchievementInfo.unlocked ? 'Conquista desbloqueada!' : 'Complete ' + selectedAchievementInfo.goal + (selectedAchievementInfo.goal === 1 ? ' treino' : ' treinos') + ' em 2027 para desbloquear.' }}</p>
                <p v-else class="mt-3 text-xs text-[var(--wn-muted)]">Cada treino em 2027 aproxima você de uma nova conquista.</p>
            </section>
</template>
<script setup>
import { computed, ref } from 'vue';
import { Award, Trophy, Medal, Flag, Zap, Crown, Check, LockKeyhole } from 'lucide-vue-next';
const props = defineProps({ progress: { type: Object, default: () => ({}) } });
const selectedAchievement = ref(null);
const milestones = [
    { goal: 1, label: 'Primeiro treino de 2027', icon: Flag },
    { goal: 5, label: 'Pegando o ritmo', icon: Zap },
    { goal: 10, label: '10 treinos no ano', icon: Medal },
    { goal: 25, label: 'Constância em ação', icon: Award },
    { goal: 50, label: '50 motivos de orgulho', icon: Trophy },
    { goal: 100, label: 'Clube dos 100', icon: Crown },
];
const achievements = computed(() => milestones.map(item => {
    const completed = Number(props.progress?.completedWorkouts || 0);
    return { ...item, unlocked: completed >= item.goal, progress: Math.min(completed, item.goal) };
}));
const selectedAchievementInfo = computed(() => achievements.value.find(item => item.goal === selectedAchievement.value));
</script>
<style scoped>
.student-achievements { margin-top: 28px; }
.student-achievement-year { border: 1px solid var(--wn-line); border-radius: 999px; padding: 3px 9px; color: var(--wn-muted); font-size: 10px; font-weight: 700; }
.student-achievement-shelf { display: flex; gap: 12px; overflow-x: auto; padding: 4px 2px 12px; scroll-snap-type: x proximity; overscroll-behavior-x: contain; scrollbar-width: thin; scrollbar-color: var(--wn-line) transparent; }
.student-achievement { flex: 0 0 100px; scroll-snap-align: start; }
.student-achievement-button { display: flex; width: 100%; flex-direction: column; align-items: center; gap: 9px; padding: 4px; border-radius: 14px; }
.student-achievement-button:hover { background: rgb(0 0 0 / 0.025); }
.student-achievement-button[aria-pressed="true"] { background: white; }
.student-achievement-medallion { display: flex; position: relative; width: 64px; height: 64px; align-items: center; justify-content: center; border: 1px solid #d6d8d3; border-radius: 50%; background: linear-gradient(145deg, #fff, #e5e7e2); color: #858981; box-shadow: inset 0 0 0 5px #f5f6f3; }
.student-achievement-status { position: absolute; right: -1px; bottom: 0; display: grid; width: 19px; height: 19px; place-items: center; border: 2px solid #f5f7f3; border-radius: 50%; background: #dfe2db; color: #676c63; }
.student-achievement-name { min-height: 32px; color: var(--wn-muted); font-size: 11px; font-weight: 600; line-height: 1.4; text-align: center; }
.student-achievement-caption { font-size: 10px; color: var(--wn-muted); }
.is-unlocked .student-achievement-medallion { background: linear-gradient(145deg, #c4f582, #a3e635); border-color: #a3e635; color: #0d3b2e; box-shadow: inset 0 0 0 5px rgb(255 255 255 / 0.25); }
.is-unlocked .student-achievement-status { background: #0d3b2e; color: #a3e635; }
.is-unlocked .student-achievement-name, .is-unlocked .student-achievement-caption { color: #0d3b2e; }
</style>
