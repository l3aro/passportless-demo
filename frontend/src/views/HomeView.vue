<script setup>
import { RouterLink } from 'vue-router'
import { useAuth } from '@/composables/useAuth'
import { useStaffAuth } from '@/composables/useStaffAuth'

const { isAuthenticated, user } = useAuth()
const { isAuthenticated: isStaffAuthenticated, user: staff } = useStaffAuth()
</script>

<template>
  <section class="page">
    <h1>Home</h1>
    <p class="muted">Public page — anyone can open this.</p>

    <div class="card">
      <p v-if="isAuthenticated">
        User signed in as <strong>{{ user.name }}</strong> ({{ user.email }}).
      </p>
      <p v-else>User guest. Log in to open Profile.</p>

      <p v-if="isStaffAuthenticated">
        Staff signed in as <strong>{{ staff.name }}</strong> ({{ staff.email }}).
      </p>
      <p v-else>Staff guest. Use Admin login for dashboard.</p>

      <nav class="links">
        <RouterLink to="/">Home</RouterLink>
        <RouterLink v-if="!isAuthenticated" to="/login">Login</RouterLink>
        <RouterLink v-if="isAuthenticated" to="/profile">Profile</RouterLink>
        <RouterLink v-if="!isStaffAuthenticated" to="/admin/login">Admin login</RouterLink>
        <RouterLink v-if="isStaffAuthenticated" to="/admin">Admin</RouterLink>
      </nav>
    </div>
  </section>
</template>

<style scoped>
.page {
  max-width: 32rem;
}

h1 {
  margin: 0 0 0.5rem;
  font-size: 1.75rem;
}

.muted {
  color: var(--color-text, #666);
  margin: 0 0 1.5rem;
}

.card {
  border: 1px solid var(--color-border, #e5e5e5);
  border-radius: 8px;
  padding: 1.25rem;
  background: var(--color-background-soft, #fafafa);
}

.links {
  display: flex;
  gap: 1rem;
  margin-top: 1rem;
}
</style>
