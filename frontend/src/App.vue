<script setup>
import { RouterLink, RouterView } from 'vue-router'
import { useAuth } from '@/composables/useAuth'
import { useStaffAuth } from '@/composables/useStaffAuth'

const { isAuthenticated, user, logout } = useAuth()
const {
  isAuthenticated: isStaffAuthenticated,
  user: staff,
  logout: staffLogout,
} = useStaffAuth()

async function onLogout() {
  await logout()
}

async function onStaffLogout() {
  await staffLogout()
}
</script>

<template>
  <div class="layout">
    <header class="topbar">
      <RouterLink class="brand" to="/">Passportless Test</RouterLink>
      <nav>
        <RouterLink to="/">Home</RouterLink>
        <RouterLink v-if="!isAuthenticated" to="/login">Login</RouterLink>
        <RouterLink v-if="isAuthenticated" to="/profile">Profile</RouterLink>
        <button v-if="isAuthenticated" type="button" class="ghost" @click="onLogout">
          Log out ({{ user.name }})
        </button>
        <span class="sep" aria-hidden="true">|</span>
        <RouterLink v-if="!isStaffAuthenticated" to="/admin/login">Admin</RouterLink>
        <RouterLink v-if="isStaffAuthenticated" to="/admin">Dashboard</RouterLink>
        <button
          v-if="isStaffAuthenticated"
          type="button"
          class="ghost admin"
          @click="onStaffLogout"
        >
          Staff out ({{ staff.name }})
        </button>
      </nav>
    </header>

    <main>
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.layout {
  width: 100%;
  max-width: 40rem;
  margin: 0 auto;
}

.topbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--color-border, #e5e5e5);
}

.brand {
  font-weight: 700;
  color: inherit;
}

nav {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}

.sep {
  color: var(--color-border, #ccc);
}

.ghost {
  background: none;
  border: none;
  padding: 0;
  font: inherit;
  color: hsla(160, 100%, 37%, 1);
  cursor: pointer;
}

.ghost.admin {
  color: #1f4b99;
}

.ghost:hover {
  text-decoration: underline;
}
</style>
