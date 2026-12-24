<script setup lang="ts">
const headings: Record<string, string> = {
  register: "Daftar akun baru",
  repeat: "Beli ulang formulir expired",
  additional: "Beli formulir tambahan",
  resend: "Kirim ulang tautan pembayaran",
};
const props = defineProps<{ mode: string; catalog: any }>();
const api = useApi(),
  emit = defineEmits(["ordered"]);
const period = ref(""),
  qty = ref<Record<string, number>>({}),
  profile = ref<Record<string, string>>({}),
  busy = ref(false),
  message = ref(""),
  error = ref("");
const available = computed(() =>
  props.catalog.periods.filter((p: any) => p.open),
);
const offers = computed(
  () => available.value.find((p: any) => p.id === period.value)?.offers || [],
);
const items = computed(() =>
  offers.value
    .filter((o: any) => qty.value[o.id]! > 0)
    .map((o: any) => ({ offer_id: o.id, quantity: qty.value[o.id] })),
);
const total = computed(() =>
  offers.value.reduce(
    (sum: number, o: any) => sum + o.price * (qty.value[o.id] || 0),
    0,
  ),
);
let key = "";
watch(period, () => (qty.value = {}));
watch(items, () => (key = ""));
async function send() {
  busy.value = true;
  error.value = message.value = "";
  try {
    const cart = { period_id: period.value, items: items.value };
    if (props.mode !== "resend") {
      const quote = await api<any>("psb/quote", "POST", cart);
      if (quote.total !== total.value)
        throw Error("Tarif berubah. Muat ulang halaman.");
    }
    if (props.mode === "additional") {
      key ||= crypto.randomUUID();
      await api("psb/additional", "POST", { ...cart, request_key: key });
      emit("ordered");
    } else {
      await api("psb/email/" + props.mode, "POST", {
        ...cart,
        ...profile.value,
      });
      message.value =
        "Jika memenuhi syarat, periksa email untuk langkah berikutnya. Akun aktif dapat masuk dan membeli dari dashboard.";
      profile.value = {};
      qty.value = {};
    }
  } catch (e: any) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <form @submit.prevent="send" class="psb-box card">
    <h2>{{ headings[mode] }}</h2>
    <p v-if="mode === 'repeat'">
      Untuk akun yang belum aktif dengan pembayaran gagal atau kedaluwarsa.
      Konfirmasikan pesanan melalui email.
    </p>
    <label v-if="mode !== 'additional'"
      >Email<input
        v-model.trim="profile.email"
        type="email"
        required
        autocomplete="email"
    /></label>
    <div v-if="mode === 'register'" class="psb-grid">
      <label>Nama lengkap<input required v-model.trim="profile.name" /></label>
      <label
        >Nomor HP<input required v-model.trim="profile.phone" type="tel"
      /></label>
      <label
        >Kata sandi<input
          required
          minlength="8"
          type="password"
          autocomplete="new-password"
          v-model="profile.password"
      /></label>
      <label
        >Konfirmasi kata sandi<input
          required
          type="password"
          autocomplete="new-password"
          v-model="profile.password_confirmation"
      /></label>
    </div>
    <template v-if="mode !== 'resend'">
      <label
        >Periode pendaftaran<select required v-model="period">
          <option value="">Pilih periode terbuka</option>
          <option v-for="p in available" :key="p.id" :value="p.id">
            {{ p.name }}
          </option>
        </select></label
      >
      <div v-for="o in offers" :key="o.id" class="psb-line">
        <label
          >{{ o.version.name }} · {{ o.grade.name }} · {{ rupiah(o.price) }} per
          formulir
          <input
            type="number"
            min="0"
            max="50"
            placeholder="0"
            v-model.number="qty[o.id]"
        /></label>
        <strong>{{ rupiah(o.price * (qty[o.id] || 0)) }}</strong>
      </div>
      <p>
        Total <strong>{{ rupiah(total) }}</strong>
      </p>
    </template>
    <p role="alert">{{ error }}</p>
    <p role="status">{{ message }}</p>
    <button class="primary" :disabled="busy || (mode !== 'resend' && !total)">
      {{ mode === "additional" ? "Buat tagihan" : "Kirim email" }}
    </button>
  </form>
</template>
