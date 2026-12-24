<script setup lang="ts">
const api = useApi(),
  catalog = ref<any>(),
  mode = ref("register"),
  token = ref(""),
  message = ref(""),
  error = ref(""),
  busy = ref(false);
onMounted(async () => {
  try {
    token.value = decodeURIComponent(location.hash.slice(1));
    if (token.value) history.replaceState(history.state, "", location.pathname);
    mode.value = token.value
      ? location.search.includes("repeat")
        ? "confirm"
        : "bill"
      : "register";
    catalog.value = await api("psb/catalog");
  } catch (e: any) {
    error.value = e.message;
  }
});
async function confirmOrder() {
  busy.value = true;
  error.value = "";
  try {
    await api("psb/confirm", "POST", { token: token.value });
    message.value = "Konfirmasi diterima. Periksa email tagihan baru.";
  } catch (e: any) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <main class="psb psb-public">
    <div class="psb-line">
      <NuxtLink to="/"><Brand /></NuxtLink
      ><NuxtLink to="/login">Login</NuxtLink>
    </div>
    <h1>Pendaftaran siswa baru</h1>
    <p role="alert">{{ error }}</p>
    <template v-if="catalog">
      <h2>{{ catalog.school?.name || "Al Giva" }}</h2>
      <p>{{ catalog.school?.address }} {{ catalog.school?.phone }}</p>
      <PsbPayment v-if="mode === 'bill'" :token="token" />
      <section v-else-if="mode === 'confirm'" class="card psb-box">
        <h2>Pembelian ulang</h2>
        <p v-if="message">{{ message }}</p>
        <button v-else class="primary" :disabled="busy" @click="confirmOrder">
          Konfirmasi pembelian ulang
        </button>
      </section>
      <template v-else>
        <p v-if="!catalog.periods.length">Belum ada periode aktif.</p>
        <section class="card psb-box" v-for="p in catalog.periods" :key="p.id">
          <small
            >{{
              p.open
                ? "Pendaftaran dibuka"
                : "Pendaftaran belum dibuka atau sudah tutup"
            }}
            · {{ p.year.name }}</small
          >
          <h2>{{ p.name }}</h2>
          <p>{{ wib(p.opens_at) }} — {{ wib(p.closes_at) }}</p>
          <p>Batas kirim formulir {{ wib(p.deadline) }}</p>
          <div v-for="o in p.offers" :key="o.id" class="psb-line">
            <span>{{ o.version.name }} · {{ o.grade.name }}</span
            ><strong>{{ rupiah(o.price) }}</strong>
          </div>
        </section>
        <div class="psb-tabs">
          <button
            v-for="(label, key) in {
              register: 'Daftar Akun Baru',
              repeat: 'Beli Ulang Formulir Expired',
              resend: 'Kirim ulang email',
            }"
            :key="key"
            :class="{ primary: mode === key }"
            @click="mode = key"
          >
            {{ label }}
          </button>
        </div>
        <PsbCart :mode="mode" :key="mode" :catalog="catalog" />
      </template>
      <a
        v-if="token"
        href="/psb"
        @click.prevent="
          token = '';
          mode = 'register';
        "
        >Kembali ke PSB</a
      >
      <p>Untuk pengembalian dana, silakan datang langsung ke sekolah.</p>
    </template>
  </main>
</template>
