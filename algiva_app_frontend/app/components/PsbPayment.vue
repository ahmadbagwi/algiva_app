<script setup lang="ts">
const props = defineProps<{ token?: string; invoice?: any }>();
const api = useApi(),
  emit = defineEmits(["refresh"]);
const redirect = ref("");
const bill = ref(props.invoice),
  password = ref(""),
  error = ref(""),
  busy = ref(false);
async function call(action: string) {
  error.value = "";
  busy.value = true;
  try {
    const data = await api<any>("psb/payment/" + action, "POST", {
      token: props.token,
      invoice_id: props.invoice?.id,
      password: password.value,
    });
    bill.value = data.invoice;
    password.value = "";
    if (action === "status") {
      if (bill.value.status !== "pending") redirect.value = "";
      emit("refresh");
    }
    if (action === "snap") {
      redirect.value = data.redirect_url || "";
      if (!data.client) {
        throw Error(
          "Client Key belum terbaca. Gunakan halaman pembayaran Midtrans.",
        );
      }
      const win = window as any;
      if (!win.snap)
        await new Promise<void>((ok, fail) => {
          const script = document.createElement("script");
          script.src = data.production
            ? "https://app.midtrans.com/snap/snap.js"
            : "https://app.sandbox.midtrans.com/snap/snap.js";
          script.dataset.clientKey = data.client;
          const failed = () => {
            clearTimeout(timer);
            script.remove();
            fail(Error("Snap tidak dapat dimuat di browser."));
          };
          const timer = setTimeout(failed, 12000);
          script.onload = () => {
            clearTimeout(timer);
            if (win.snap?.pay) ok();
            else failed();
          };
          script.onerror = failed;
          document.head.append(script);
        });
      const check = () => call("status");
      win.snap.pay(data.snap, {
        onSuccess: check,
        onPending: check,
        onError: () => {
          error.value =
            "Pop-up Snap gagal. Periksa status atau buka halaman Midtrans.";
        },
        onClose: check,
      });
    }
  } catch (e: any) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <section class="card psb-box">
    <form v-if="!bill" @submit.prevent="call('bill')">
      <h2>Verifikasi email dan tagihan</h2>
      <label
        >Kata sandi pendaftaran (hanya verifikasi pertama)<input
          type="password"
          v-model="password"
          autocomplete="current-password" /></label
      ><button :disabled="busy" class="primary">Buka tagihan</button>
    </form>
    <template v-else>
      <h3>Tagihan {{ bill.id }}</h3>
      <p v-for="item in bill.purchase.items" :key="item.id">
        {{ item.name }} · {{ item.quantity }} × {{ rupiah(item.price) }} =
        {{ rupiah(item.subtotal) }}
      </p>
      <strong>{{ rupiah(bill.total) }} · {{ stateName(bill.status) }}</strong>
      <p v-if="bill.status === 'paid'">
        Pembayaran terverifikasi. <NuxtLink to="/login">Masuk ke akun</NuxtLink>
      </p>
      <div v-else-if="bill.purchase.status === 'open'">
        <button
          class="primary"
          :disabled="busy || bill.review"
          @click="call('snap')"
        >
          Bayar sekarang
        </button>
        <button :disabled="busy" @click="call('status')">Periksa status</button>
        <p v-if="redirect && bill.status === 'pending'">
          Jika daftar metode pembayaran tidak muncul,
          <a :href="redirect" target="_blank" rel="noopener noreferrer"
            >buka halaman pembayaran Midtrans ↗</a
          >. Setelah membayar, kembali dan pilih Periksa status.
        </p>
        <p v-if="['expired', 'failed'].includes(bill.status)">
          Coba bayar lagi atau pilih Beli Ulang Formulir Expired di halaman PSB
          jika akun belum aktif.
        </p>
      </div>
      <p v-else>Tagihan sudah diganti.</p>
    </template>
    <p role="alert">{{ error }}</p>
  </section>
</template>
