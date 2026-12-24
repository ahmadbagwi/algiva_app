<script setup lang="ts">
const api = useApi(),
  account = useAccount();
const can = (p: string) => account.value?.permissions.includes("psb." + p);
const tabs = computed(() => [
  ...(account.value?.roles.includes("Orangtua")
    ? [
        ["mine/entries", "Formulir saya"],
        ["mine/invoices", "Pembelian saya"],
        ["additional", "Beli formulir tambahan"],
      ]
    : []),
  ...(can("configure") ? [["setup", "Pengaturan PSB"]] : []),
  ...(can("review")
    ? [
        ["admin/invoices", "Tagihan"],
        ["admin/entries", "Calon siswa"],
      ]
    : []),
]);
const tab = ref(tabs.value[0]?.[0] || ""),
  page = ref(1),
  staff = computed(() => tab.value.startsWith("admin")),
  bills = computed(() => tab.value.endsWith("invoices"));
const data = ref<any>(),
  catalog = ref<any>(),
  options = ref<any>(),
  filters = ref<Record<string, string>>({
    period: "",
    version: "",
    payment: "",
    form: "",
    selection: "",
  }),
  error = ref(""),
  message = ref(""),
  busy = ref(false),
  current = ref<any>(),
  answers = ref<any>({}),
  note = ref(""),
  code = ref("");
const editable = computed(
  () =>
    !staff.value &&
    current.value?.status === "draft" &&
    new Date(current.value.item.purchase.period.deadline) > new Date(),
);
const loaded = computed(() => tab.value.includes("/"));
async function catalogs() {
  try {
    catalog.value = await api("psb/catalog");
    if (can("review")) options.value = await api("psb/filters");
  } catch (e: any) {
    error.value = e.message;
  }
}
async function load() {
  if (!loaded.value) return;
  busy.value = true;
  try {
    const query = new URLSearchParams({
      ...filters.value,
      page: String(page.value),
    });
    data.value = await api<any>("psb/" + tab.value + "?" + query);
  } catch (e: any) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
onMounted(() => {
  catalogs();
  load();
});
function choose(key: string) {
  tab.value = key;
  current.value = null;
  filters.value = {
    period: "",
    version: "",
    payment: "",
    form: "",
    selection: "",
  };
  page.value = 1;
  data.value = null;
  message.value = error.value = "";
  load();
}
function detail(item: any) {
  current.value = item;
  error.value = message.value = code.value = "";
  note.value = item.note || "";
  if (!bills.value) {
    answers.value = { ...item.answers };
    for (const f of item.version.fields)
      if (f.type === "checkbox") answers.value[f.key] ??= [];
  }
}
async function act(action: string, payload?: any) {
  const id = current.value.id;
  if (
    action === "submit" &&
    !confirm("Kirim final? Setelah dikirim, jawaban dan dokumen terkunci.")
  )
    return;
  if (
    action === "review" &&
    payload.selection &&
    !confirm("Tetapkan keputusan seleksi ini?")
  )
    return;
  busy.value = true;
  error.value = message.value = "";
  try {
    const path = "psb/entries/" + id;
    if (["save", "submit"].includes(action)) {
      await api(path, "PUT", {
        answers: answers.value,
        final: action === "submit",
      });
    } else if (action === "upload") {
      await api(path + "/files", "POST", payload);
    } else if (action === "remove") {
      await api(path + "/files/" + payload, "DELETE");
    } else if (action === "review") {
      await api("psb/review/" + id, "POST", {
        ...payload,
        note: note.value,
        student_code: code.value || undefined,
      });
    } else if (action === "check") {
      await api("psb/reconcile/" + id, "POST");
    }
    await load();
    const updated = data.value.data.find((i: any) => i.id === id);
    if (updated && ["upload", "remove"].includes(action))
      current.value.documents = updated.documents;
    else if (updated) detail(updated);
    else current.value = null;
    message.value =
      action === "upload" || action === "remove"
        ? "Dokumen diperbarui. Simpan jawaban sebelum kembali."
        : "Data diperbarui.";
  } catch (e: any) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
function upload(field: string, file: File, replace?: string) {
  const body = new FormData();
  body.append("field", field);
  body.append("file", file);
  if (replace) body.append("replace", replace);
  act("upload", body);
}
</script>
<template>
  <div class="psb">
    <div class="psb-tabs">
      <button
        v-for="[key, title] in tabs"
        :key="key"
        :disabled="busy"
        :class="{ primary: tab === key }"
        @click="choose(key!)"
      >
        {{ title }}
      </button>
    </div>
    <PsbSetup v-if="tab === 'setup'" @changed="catalogs" />
    <PsbCart
      v-else-if="tab === 'additional' && catalog"
      mode="additional"
      :catalog="catalog"
      @ordered="choose('mine/invoices')"
    />
    <template v-else-if="loaded">
      <template v-if="current">
        <button
          @click="
            current = null;
            message = error = '';
            load();
          "
        >
          ← Kembali ke daftar
        </button>
        <template v-if="bills">
          <PsbPayment v-if="!staff" :invoice="current" @refresh="load" />
          <section v-else class="card psb-box">
            <h3>{{ current.purchase.user.name }} · {{ current.id }}</h3>
            <p v-for="i in current.purchase.items" :key="i.id">
              {{ i.name }} · {{ i.quantity }} × {{ rupiah(i.price) }} =
              {{ rupiah(i.subtotal) }}
            </p>
            <p>{{ rupiah(current.total) }} · {{ stateName(current.status) }}</p>
            <button :disabled="busy" @click="act('check')">
              Rekonsiliasi status
            </button>
          </section>
          <section class="card psb-box">
            <h3>Riwayat transaksi</h3>
            <p v-for="t in current.attempts" :key="t.id">
              {{ wib(t.created_at) }} · {{ t.id }} · {{ stateName(t.status) }} ·
              Batas {{ wib(t.expires_at) }}
            </p>
            <p v-if="!current.attempts.length">Belum ada transaksi.</p>
          </section>
        </template>
        <section v-else class="card psb-box">
          <small
            >{{ current.item.purchase.period.name }} ·
            {{ stateName(current.status) }}</small
          >
          <h2>{{ current.item.name }} · Formulir {{ current.slot }}</h2>
          <p>Batas kirim {{ wib(current.item.purchase.period.deadline) }}</p>
          <p v-if="current.saved_at">
            Terakhir disimpan {{ wib(current.saved_at) }}
          </p>
          <p>
            {{ stateName(current.verification) }} ·
            {{
              current.selection === "failed"
                ? "Tidak lulus"
                : stateName(current.selection)
            }}
            · {{ current.note }}
          </p>
          <fieldset :disabled="busy">
            <PsbFields
              :fields="current.version.fields"
              :answers="answers"
              :docs="current.documents"
              :readonly="!editable"
              @upload="upload"
              @remove="(id) => act('remove', id)"
              @error="(msg) => (error = msg)"
            />
            <footer v-if="editable">
              <button @click="act('save')">Simpan draf</button
              ><button class="primary" @click="act('submit')">
                Kirim final
              </button>
            </footer>
            <template
              v-if="
                staff &&
                current.status === 'submitted' &&
                current.selection === 'undecided'
              "
            >
              <label
                >Catatan verifikasi atau seleksi<textarea v-model="note" />
              </label>
              <button @click="act('review', { verification: 'verified' })">
                Verifikasi</button
              ><button
                class="danger"
                @click="act('review', { verification: 'rejected' })"
              >
                Tolak verifikasi
              </button>
              <template
                v-if="can('decide') && current.verification === 'verified'"
              >
                <label
                  >Kode siswa bila sudah terdaftar di master<input
                    v-model.trim="code"
                /></label>
                <button
                  class="primary"
                  @click="act('review', { selection: 'passed' })"
                >
                  Lulus</button
                ><button
                  class="danger"
                  @click="act('review', { selection: 'failed' })"
                >
                  Tidak lulus
                </button>
              </template>
            </template>
          </fieldset>
        </section>
        <details class="card psb-box">
          <summary>Riwayat status</summary>
          <p v-for="ev in current.events" :key="ev.id">
            {{ wib(ev.created_at) }} · {{ ev.kind }} · {{ ev.state }}
            {{ ev.note }}
          </p>
        </details>
      </template>
      <section v-else class="card psb-box">
        <form
          v-if="staff && options"
          class="psb-grid"
          @submit.prevent="
            page = 1;
            load();
          "
        >
          <input
            type="search"
            v-model="filters.q"
            placeholder="Cari nama, email, atau nomor"
            aria-label="Cari"
          />
          <select v-model="filters.period" aria-label="Periode">
            <option value="">Semua periode</option>
            <option v-for="p in options.periods" :key="p.id" :value="p.id">
              {{ p.name }}
            </option>
          </select>
          <select v-model="filters.version" aria-label="Formulir">
            <option value="">Semua formulir</option>
            <option v-for="v in options.versions" :key="v.id" :value="v.id">
              {{ v.name }} v{{ v.number }}
            </option>
          </select>
          <select
            v-if="bills"
            v-model="filters.payment"
            aria-label="Pembayaran"
          >
            <option value="">Semua pembayaran</option>
            <option
              v-for="s in [
                'unpaid',
                'pending',
                'paid',
                'expired',
                'failed',
                'cancelled',
              ]"
              :key="s"
              :value="s"
            >
              {{ stateName(s) }}
            </option>
          </select>
          <template v-else>
            <select v-model="filters.form" aria-label="Status isian">
              <option value="">Semua isian</option>
              <option value="draft">Draf</option>
              <option value="submitted">Terkirim</option>
            </select>
            <select v-model="filters.selection" aria-label="Seleksi">
              <option value="">Semua seleksi</option>
              <option value="undecided">Belum diputuskan</option>
              <option value="passed">Lulus</option>
              <option value="failed">Tidak lulus</option>
            </select>
          </template>
          <button>Terapkan filter</button>
        </form>
        <p v-if="busy">Memuat…</p>
        <template v-else-if="data">
          <p>
            {{ data.total }} {{ bills ? "tagihan" : "formulir" }} · Halaman
            {{ page }} dari {{ data.last_page }}
          </p>
          <article class="psb-line" v-for="i in data.data" :key="i.id">
            <div v-if="bills">
              <small
                >{{ i.purchase.period.name }} ·
                {{ i.purchase.user.name }}</small
              >
              <h3>{{ rupiah(i.total) }} · {{ stateName(i.status) }}</h3>
              <strong v-if="i.review" class="danger">Perlu pemeriksaan</strong>
              <p>
                {{
                  i.purchase.items
                    .map((x: any) => x.quantity + " × " + x.name)
                    .join(", ")
                }}
                · {{ stateName(i.purchase.status) }}
              </p>
              <small>{{ i.id }}</small>
            </div>
            <div v-else>
              <small
                >{{ i.item.purchase.period.name }} · {{ i.user.name }}</small
              >
              <h3>{{ i.answers.full_name || i.item.name + " · " + i.slot }}</h3>
              <p>
                {{ i.item.name }} · {{ stateName(i.status) }} ·
                {{ stateName(i.verification) }} ·
                {{
                  i.selection === "failed"
                    ? "Tidak lulus"
                    : stateName(i.selection)
                }}
              </p>
              <small
                >Batas kirim {{ wib(i.item.purchase.period.deadline) }}</small
              >
            </div>
            <button @click="detail(i)">Buka →</button>
          </article>
          <footer>
            <button
              :disabled="page <= 1"
              @click="
                page--;
                load();
              "
            >
              Sebelumnya</button
            ><button
              :disabled="page >= data.last_page"
              @click="
                page++;
                load();
              "
            >
              Berikutnya
            </button>
          </footer>
        </template>
      </section>
    </template>
    <p role="alert">{{ error }}</p>
    <p role="status">{{ message }}</p>
  </div>
</template>
