<script setup>
import { RouterLink } from 'vue-router'
import { useAuth } from '@/composables/useAuth'

const { isAuthenticated, user } = useAuth()
</script>

<template>
  <section class="page">
    <h1>Home</h1>
    <p class="muted">Public page — anyone can open this.</p>

    <div class="card">
      <p v-if="isAuthenticated">
        Signed in as <strong>{{ user.name }}</strong> ({{ user.email }}).
      </p>
      <p v-else>You are a guest. Log in to open Profile.</p>

      <nav class="links">
        <RouterLink to="/">Home</RouterLink>
        <RouterLink v-if="!isAuthenticated" to="/login">Login</RouterLink>
        <RouterLink v-if="isAuthenticated" to="/profile">Profile</RouterLink>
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
