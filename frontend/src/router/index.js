import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '@/composables/useAuth'
import { useStaffAuth } from '@/composables/useStaffAuth'
import HomeView from '@/views/HomeView.vue'
import LoginView from '@/views/LoginView.vue'
import ProfileView from '@/views/ProfileView.vue'
import AdminLoginView from '@/views/admin/AdminLoginView.vue'
import AdminDashboardView from '@/views/admin/AdminDashboardView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView,
      meta: { access: 'public' },
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { access: 'guest' },
    },
    {
      path: '/profile',
      name: 'profile',
      component: ProfileView,
      meta: { access: 'auth' },
    },
    {
      path: '/admin/login',
      name: 'admin-login',
      component: AdminLoginView,
      meta: { access: 'admin-guest' },
    },
    {
      path: '/admin',
      name: 'admin',
      component: AdminDashboardView,
      meta: { access: 'admin-auth' },
    },
  ],
})

router.beforeEach(async (to) => {
  const access = to.meta.access
  const isAdminRoute = access === 'admin-guest' || access === 'admin-auth'

  if (isAdminRoute) {
    const { isAuthenticated, bootstrap, bootstrapped } = useStaffAuth()

    if (!bootstrapped.value) {
      await bootstrap({ allowRefresh: access === 'auth' || access === 'admin-auth' })
    }

    if (access === 'admin-guest' && isAuthenticated.value) {
      return { name: 'admin' }
    }

    if (access === 'admin-auth' && !isAuthenticated.value) {
      return { name: 'admin-login', query: { redirect: to.fullPath } }
    }

    return true
  }

  const { isAuthenticated, bootstrap, bootstrapped } = useAuth()

  if (!bootstrapped.value) {
    await bootstrap({ allowRefresh: access === 'auth' || access === 'admin-auth' })
  }

  if (access === 'guest' && isAuthenticated.value) {
    return { name: 'profile' }
  }

  if (access === 'auth' && !isAuthenticated.value) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  return true
})

export default router
