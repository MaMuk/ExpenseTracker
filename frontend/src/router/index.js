import { createRouter, createWebHistory } from 'vue-router'
import { useAppStore } from '../stores/app'
import { useAuthStore } from '../stores/auth'

const routes = [
    {
        path: '/setup',
        component: () => import('../layouts/AuthLayout.vue'),
        children: [
            { path: '', component: () => import('../views/SetupView.vue') }
        ]
    },
    {
        path: '/login',
        component: () => import('../layouts/AuthLayout.vue'),
        children: [
            { path: '', component: () => import('../views/LoginView.vue') }
        ]
    },
    {
        path: '/',
        component: () => import('../layouts/MainLayout.vue'),
        children: [
            { path: '', component: () => import('../views/ExpensesView.vue') }
        ]
    },
    {
        path: '/add-expense',
        component: () => import('../layouts/MainLayout.vue'),
        children: [
            { path: '', component: () => import('../views/AddExpenseView.vue') }
        ]
    },
    {
        path: '/process-expenses',
        component: () => import('../layouts/MainLayout.vue'),
        children: [
            { path: '', component: () => import('../views/ProcessExpensesView.vue') }
        ]
    }
]

const router = createRouter({
    history: createWebHistory(),
    routes
})

router.beforeEach((to, from, next) => {
    const appStore = useAppStore()
    const authStore = useAuthStore()

    if (!appStore.apiUrl && to.path !== '/setup') {
        next('/setup')
    } else if (appStore.apiUrl && !authStore.token && to.path !== '/login' && to.path !== '/setup') {
        next('/login')
    } else {
        next()
    }
})

export default router
