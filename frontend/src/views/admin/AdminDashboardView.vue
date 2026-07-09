<script setup>
import { RouterLink, useRouter } from 'vue-router'
import { useStaffAuth } from '@/composables/useStaffAuth'

const { user, logout } = useStaffAuth()
const router = useRouter()

async function onLogout() {
  await logout()
  router.push({ name: 'admin-login' })
}
</script>

<template>
  <section class="page">
    <h1>Admin dashboard</h1>
    <p class="muted">Staff auth only — guests go to /admin/login.</p>

    <div class="card">
      <dl>
        <div>
          <dt>Name</dt>
          <dd>{{ user?.name }}</dd>
        </div>
        <div>
          <dt>Email</dt>
          <dd>{{ user?.email }}</dd>
        </div>
        <div>
          <dt>Staff ID</dt>
          <dd>{{ user?.id }}</dd>
        </div>
      </dl>

      <div class="actions">
        <RouterLink to="/">Home</RouterLink>
        <button type="button" @click="onLogout">Log out</button>
      </div>
    </div>
  </section>
</template>

<style scoped>
.page {
  max-width: 28rem;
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

dl {
  margin: 0 0 1.25rem;
  display: grid;
  gap: 0.75rem;
}

dt {
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-text, #888);
  margin: 0;
}

dd {
  margin: 0.15rem 0 0;
  font-weight: 600;
}

.actions {
  display: flex;
  align-items: center;
  gap: 1rem;
}

button {
  padding: 0.45rem 0.9rem;
  border: 1px solid var(--color-border, #ccc);
  border-radius: 6px;
  background: #fff;
  font: inherit;
  cursor: pointer;
}

button:hover {
  background: #f0f0f0;
}
</style>
