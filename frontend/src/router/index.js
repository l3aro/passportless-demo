import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '@/composables/useAuth'
import HomeView from '@/views/HomeView.vue'
import LoginView from '@/views/LoginView.vue'
import ProfileView from '@/views/ProfileView.vue'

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
  ],
})

router.beforeEach(async (to) => {
  const { isAuthenticated, bootstrap, bootstrapped } = useAuth()

  if (!bootstrapped.value) {
    await bootstrap()
  }

  const access = to.meta.access

  if (access === 'guest' && isAuthenticated.value) {
    return { name: 'profile' }
  }

  if (access === 'auth' && !isAuthenticated.value) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  return true
})

export default router
