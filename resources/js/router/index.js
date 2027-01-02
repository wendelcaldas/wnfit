import { createRouter, createWebHistory } from 'vue-router';

const DashboardView = () => import('../views/DashboardView.vue');
const FinanceView = () => import('../views/FinanceView.vue');
const LoginView = () => import('../views/LoginView.vue');
const ComingSoonView = () => import('../views/ComingSoonView.vue');
const RegisterView = () => import('../views/RegisterView.vue');
const StudentDetailView = () => import('../views/StudentDetailView.vue');
const StudentFormView = () => import('../views/StudentFormView.vue');
const StudentsView = () => import('../views/StudentsView.vue');
const UsersSettingsView = () => import('../views/UsersSettingsView.vue');
const WorkoutsView = () => import('../views/WorkoutsView.vue');
const WorkoutBuilderView = () => import('../views/WorkoutBuilderView.vue');
const ScheduleView = () => import('../views/ScheduleView.vue');
import { useAuthStore } from '../stores/auth';
import { useStudentAuthStore } from '../stores/studentAuth';

export const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/aluno', redirect: '/aluno/inicio' },
        { path: '/aluno/entrar', component: () => import('../views/StudentLoginView.vue'), meta: { studentPortal: true, studentGuest: true } },
        { path: '/aluno/senha', component: () => import('../views/StudentPasswordView.vue'), meta: { studentPortal: true, password: true } },
        { path: '/aluno/inicio', component: () => import('../views/StudentHomeView.vue'), meta: { studentPortal: true } },
        { path: '/aluno/perfil', component: () => import('../views/StudentProfileView.vue'), meta: { studentPortal: true } },
        { path: '/aluno/agenda', redirect: '/aluno/inicio' },
        { path: '/aluno/evento/:id/album', component: () => import('../views/StudentEventAlbumView.vue'), meta: { studentPortal: true, studentEvents: true } },
        { path: '/aluno/evento/:id', component: () => import('../views/StudentEventView.vue'), meta: { studentPortal: true, studentEvents: true } },
        { path: '/aluno/evento', component: () => import('../views/StudentEventView.vue'), meta: { studentPortal: true, studentEvents: true } },
        { path: '/aluno/treinos', component: () => import('../views/StudentWorkoutsView.vue'), meta: { studentPortal: true } },
        { path: '/aluno/sessao/:id', component: () => import('../views/StudentSessionView.vue'), meta: { studentPortal: true } },
        { path: '/evento/:slug', component: () => import('../views/PublicEventView.vue'), meta: { public: true } },
        { path: '/eventos', component: ComingSoonView, meta: { requiresAuth: true, moduleTitle: 'Eventos' } },
        { path: '/configuracoes', redirect: '/configuracoes/usuarios' },
        { path: '/agendar/:token', component: () => import('../views/PublicBookingView.vue'), meta: { public: true } },
        { path: '/agenda-publica/:slug', component: () => import('../views/PublicScheduleView.vue'), meta: { public: true } },
        { path: '/configuracoes/horarios', component: () => import('../views/HoursSettingsView.vue'), meta: { requiresAuth: true, module: 'schedule' } },
        { path: '/configuracoes/unidades', component: () => import('../views/UnitsSettingsView.vue'), meta: { requiresAuth: true } },
        { path: '/configuracoes/planos', component: () => import('../views/PlansSettingsView.vue'), meta: { requiresAuth: true } },
        { path: '/financeiro', name: 'financeiro', component: FinanceView, meta: { requiresAuth: true, module: 'finance' } },
        {
            path: '/',
            redirect: '/entrar',
        },
        {
            path: '/entrar',
            name: 'entrar',
            component: LoginView,
            meta: { guest: true },
        },
        {
            path: '/cadastro',
            name: 'cadastro',
            component: RegisterView,
            meta: { guest: true },
        },
        {
            path: '/painel',
            name: 'painel',
            component: DashboardView,
            meta: { requiresAuth: true },
        },
        {
            path: '/alunos',
            name: 'alunos',
            component: StudentsView,
            meta: { requiresAuth: true, module: 'students' },
        },
        {
            path: '/alunos/novo',
            name: 'alunos.novo',
            component: StudentFormView,
            meta: { requiresAuth: true, module: 'students' },
        },
        {
            path: '/alunos/:id',
            name: 'alunos.detalhe',
            component: StudentDetailView,
            meta: { requiresAuth: true, module: 'students' },
        },
        {
            path: '/treinos',
            name: 'treinos',
            component: WorkoutsView,
            meta: { requiresAuth: true, module: 'workouts' },
        },
        {
            path: '/treinos/novo',
            name: 'treinos.novo',
            component: WorkoutBuilderView,
            meta: { requiresAuth: true, module: 'workouts' },
        },
        {
            path: '/treinos/:id/editar',
            name: 'treinos.editar',
            component: WorkoutBuilderView,
            meta: { requiresAuth: true, module: 'workouts' },
        },
        {
            path: '/agenda',
            name: 'agenda',
            component: ScheduleView,
            meta: { requiresAuth: true, module: 'schedule' },
        },
        {
            path: '/configuracoes/usuarios',
            name: 'configuracoes.usuarios',
            component: UsersSettingsView,
            meta: { requiresAuth: true },
        },
        {
            path: '/mensagens',
            name: 'mensagens',
            component: () => import('../views/MessagingSettingsView.vue'),
            meta: { requiresAuth: true, module: 'messaging' },
        },
        {
            path: '/modulos',
            component: () => import('../views/InternalModulesView.vue'),
            meta: { requiresAuth: true, internal: true },
        },
        { path: '/interno/feedbacks', component: () => import('../views/InternalStudentFeedbackView.vue'), meta: { requiresAuth: true, internal: true } },
        { path: '/configuracoes/mensagens', redirect: { name: 'mensagens' } },
        {
            path: '/login',
            redirect: '/entrar',
        },
        {
            path: '/register',
            redirect: '/cadastro',
        },
        {
            path: '/dashboard',
            redirect: '/painel',
        },
        {
            path: '/students',
            redirect: '/alunos',
        },
    ],
});

router.beforeEach(async (to) => {
    if (to.meta.public) return true;
    if (to.meta.studentPortal) {
        const studentAuth = useStudentAuthStore();
        try { await studentAuth.fetch(); } catch { if (!studentAuth.loaded) studentAuth.apply({ student: null }); }
        if (!studentAuth.student) return to.meta.studentGuest ? true : {path:'/aluno/entrar',query:{redirect:to.fullPath}};
        if (studentAuth.student.mustChangePassword) return to.meta.password ? true : {path:'/aluno/senha',query:{redirect:to.query.redirect || to.fullPath}};
        if (to.meta.studentEvents && !studentAuth.student.canAccessEvents) return '/aluno/inicio';
        if (to.meta.studentGuest) { const target = to.query.redirect; return typeof target === 'string' && /^\/(evento\/|aluno\/(?:agenda|evento|inicio|treinos|sessao|perfil)(?:\/|$))/.test(target) && target !== to.path ? target : '/aluno/inicio'; }
        return true;
    }
    const auth = useAuthStore();

    await auth.fetchUser();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return '/entrar';
    }

    if ((to.meta.module && !auth.organization?.modules?.[to.meta.module])
        || (to.meta.internal && !auth.user?.isWnfitInternal)) {
        return '/painel';
    }

    if (to.meta.guest && auth.isAuthenticated) {
        return '/painel';
    }
});
