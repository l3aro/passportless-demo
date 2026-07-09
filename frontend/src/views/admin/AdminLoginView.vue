<script setup>
import { ref } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useStaffAuth } from '@/composables/useStaffAuth'

const email = ref('staff@example.com')
const password = ref('staff123')
const error = ref('')
const router = useRouter()
const route = useRoute()
const { login, testUsers } = useStaffAuth()

function fillTestUser(u) {
  email.value = u.email
  password.value = u.password
  error.value = ''
}

async function onSubmit() {
  error.value = ''
  const result = await login(email.value.trim(), password.value)
  if (!result.ok) {
    error.value = result.error
    return
  }
  const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/admin'
  router.push(redirect)
}
</script>

<template>
  <section class="page">
    <h1>Admin login</h1>
    <p class="muted">Staff guest only — signed-in staff redirect to dashboard.</p>

    <form class="card" @submit.prevent="onSubmit">
      <label>
        Email
        <input v-model="email" type="email" autocomplete="username" required />
      </label>
      <label>
        Password
        <input v-model="password" type="password" autocomplete="current-password" required />
      </label>

      <p v-if="error" class="error" role="alert">{{ error }}</p>

      <button type="submit">Sign in as staff</button>
    </form>

    <div class="card test-data">
      <h2>Test staff accounts</h2>
      <ul>
        <li v-for="u in testUsers" :key="u.email">
          <button type="button" class="linkish" @click="fillTestUser(u)">
            {{ u.name }} — {{ u.email }} / {{ u.password }}
          </button>
        </li>
      </ul>
    </div>

    <p class="back">
      <RouterLink to="/">← Home</RouterLink>
    </p>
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

h2 {
  margin: 0 0 0.75rem;
  font-size: 1rem;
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
  margin-bottom: 1rem;
}

form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

label {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  font-size: 0.9rem;
}

input {
  padding: 0.5rem 0.65rem;
  border: 1px solid var(--color-border, #ccc);
  border-radius: 6px;
  font: inherit;
}

button[type='submit'] {
  padding: 0.55rem 1rem;
  border: none;
  border-radius: 6px;
  background: #1f4b99;
  color: #fff;
  font: inherit;
  cursor: pointer;
}

button[type='submit']:hover {
  filter: brightness(1.05);
}

.error {
  margin: 0;
  color: #b00020;
  font-size: 0.9rem;
}

.test-data ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

.test-data li + li {
  margin-top: 0.5rem;
}

.linkish {
  background: none;
  border: none;
  padding: 0;
  font: inherit;
  color: #1f4b99;
  cursor: pointer;
  text-align: left;
}

.linkish:hover {
  text-decoration: underline;
}

.back {
  margin-top: 0.5rem;
}
</style>
