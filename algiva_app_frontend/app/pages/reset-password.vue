<script setup lang="ts">
const api = useApi();
const email = ref(""), token = ref(""), password = ref(""), confirmation = ref("");
const busy = ref(false), message = ref(""), error = ref("");
onMounted(() => {
  const params = new URLSearchParams(location.hash.slice(1));
  token.value = params.get("token") || "";
  email.value = params.get("email") || "";
  if (location.hash) history.replaceState(history.state, "", location.pathname);
});
async function submit() {
  busy.value = true;
  error.value = "";
  try {
    if (token.value) {
      await api("reset-password", "POST", {
        email: email.value, token: token.value,
        password: password.value, password_confirmation: confirmation.value,
      });
      message.value = "Kata sandi diperbarui. Silakan masuk kembali.";
    } else {
      await api("forgot-password", "POST", { email: email.value });
      message.value = "Jika akun aktif ditemukan, tautan akan dikirim ke email Anda.";
    }
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <main class="center">
    <form class="card login" @submit.prevent="submit">
      <Brand />
      <h1>Pemulihan akun</h1>
      <p v-if="message" role="status">{{ message }}</p>
      <template v-else>
        <label>Email<input v-model.trim="email" autocomplete="username" type="email" required /></label>
        <template v-if="token">
          <label>Kata sandi baru (minimal 8 karakter)<input v-model="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required /></label>
          <label>Ulangi kata sandi<input v-model="confirmation" type="password" autocomplete="new-password" required /></label>
        </template>
        <p role="alert">{{ error }}</p>
        <button class="primary" :disabled="busy">{{ token ? "Simpan kata sandi" : "Kirim tautan" }}</button>
      </template>
      <NuxtLink to="/login">Kembali ke halaman masuk</NuxtLink>
    </form>
  </main>
</template>
