<script setup lang="ts">
import type { Account } from "~/composables/useApi";
const api = useApi(),
  account = useAccount();
const email = ref(""),
  password = ref(""),
  error = ref(""),
  busy = ref(false);
async function login() {
  busy.value = true;
  error.value = "";
  try {
    account.value = await api<Account>("login", "POST", {
      email: email.value,
      password: password.value,
    });
    await navigateTo("/dashboard");
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <main class="center">
    <form class="card login" @submit.prevent="login">
      <Brand />
      <h1>Masuk ke akun</h1>
      <label
        >Email<input
          v-model="email"
          required
          type="email"
          autocomplete="username"
          placeholder="nama@sekolah.id"
      /></label>
      <label
        >Password<input
          v-model="password"
          required
          type="password"
          autocomplete="current-password"
      /></label>
      <p role="alert">{{ error }}</p>
      <button class="primary" :disabled="busy">
        {{ busy ? "Memeriksa…" : "Masuk" }}
      </button>
      <NuxtLink to="/reset-password">Lupa kata sandi?</NuxtLink>
      <NuxtLink to="/">← Kembali ke beranda</NuxtLink>
    </form>
  </main>
</template>
