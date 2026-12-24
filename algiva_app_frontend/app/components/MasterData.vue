<script setup lang="ts">
import type { MasterPage, MasterRow } from "~/utils/master";
const { section } = defineProps<{ section: string }>();
const account = useAccount();
const api = useApi();
const path = "master/" + section;
const meta = resources[section]!;
const fields = computed(() =>
  meta.fields.filter((f) => f !== "user_id" || canAdminister(account.value)),
);
const filters = computed(() =>
  fields.value.filter(
    (f) => (references[f] && f !== "user_id") || f === "is_teacher",
  ),
);
const period = ["placements", "supervisions"].includes(section);
const archived = ref(false);
const result = ref<MasterPage>();
const search = ref(""),
  filter = ref(""),
  value = ref<string | null>(null),
  page = ref(1);
const busy = ref(false),
  loading = ref(false),
  error = ref(""),
  formError = ref(""),
  notice = ref("");
const dialog = ref<HTMLDialogElement>();
const row = ref<MasterRow>();
const form = ref<Record<string, any>>({});
const removal = period || section === "teachings" ? "Arsipkan" : "Hapus";
const deleting = ref(false);
let serial = 0;
async function load() {
  const current = ++serial;
  loading.value = true;
  error.value = "";
  const params = new URLSearchParams({
    q: search.value,
    page: String(page.value),
  });
  if (archived.value) params.set("archived", "1");
  if (filter.value && value.value) params.set(filter.value, value.value);
  try {
    const data = await api<MasterPage>(path + "?" + params);
    if (current === serial) result.value = data;
  } catch (e) {
    if (current === serial) error.value = (e as Error).message;
  } finally {
    if (current === serial) loading.value = false;
  }
}
onMounted(load);
let timer: ReturnType<typeof setTimeout>;
watch([search, value, archived], () => {
  clearTimeout(timer);
  timer = setTimeout(() => {
    page.value = 1;
    load();
  }, 280);
});
onUnmounted(() => clearTimeout(timer));
function open(item?: MasterRow, remove = false) {
  deleting.value = remove;
  row.value = item;
  notice.value = formError.value = "";
  form.value = Object.fromEntries(
    fields.value.map((f) => [
      f,
      item?.[f] ?? (f === "is_teacher" ? false : null),
    ]),
  );
  dialog.value?.showModal();
}
async function save() {
  busy.value = true;
  formError.value = "";
  try {
    const target = path + (row.value ? "/" + row.value.id : "");
    if (deleting.value) await api(target, "DELETE");
    else await api(target, row.value ? "PUT" : "POST", form.value);
    dialog.value?.close();
    notice.value = deleting.value
      ? "Data dihapus dari daftar."
      : "Data tersimpan.";
    if (!row.value) page.value = 1;
    if (deleting.value && result.value?.data.length === 1 && page.value > 1)
      page.value--;
    await load();
  } catch (e) {
    formError.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
function optional(field: string) {
  return (
    ["address", "phone", "user_id"].includes(field) ||
    (period && field === "ends_on")
  );
}
function locked(field: string) {
  return (
    !!row.value && (field === "person_id" || (period && field !== "ends_on"))
  );
}
</script>
<template>
  <section class="card master">
    <div class="toolbar">
      <input
        v-model="search"
        type="search"
        :placeholder="'Cari ' + meta.title.toLowerCase()"
        aria-label="Cari"
      />
      <select
        v-if="filters.length"
        v-model="filter"
        aria-label="Filter"
        @change="value = null"
      >
        <option value="">Semua data</option>
        <option v-for="f in filters" :key="f" :value="f">
          {{ titles[f] }}
        </option>
      </select>
      <label v-if="period || section === 'teachings'" class="check"
        ><input v-model="archived" type="checkbox" />Lihat arsip</label
      >
      <button
        v-if="!archived && (section !== 'schools' || !result?.total)"
        class="primary"
        @click="open()"
      >
        ＋ Tambah
      </button>
    </div>
    <div v-if="filter" class="filter">
      <select
        v-if="filter === 'is_teacher'"
        v-model="value"
        aria-label="Status guru"
      >
        <option :value="null">Semua</option>
        <option value="1">Guru</option>
        <option value="0">Non-guru</option>
      </select>
      <MasterPicker v-else :key="filter" v-model="value" :field="filter" />
    </div>
    <p v-if="notice" role="status">{{ notice }}</p>
    <p v-if="error" role="alert">
      {{ error }} <button @click="load">Coba lagi</button>
    </p>
    <p v-else-if="loading">Memuat data…</p>
    <template v-else-if="result">
      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th v-for="f in fields" :key="f">{{ titles[f] }}</th>
              <th>Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in result.data" :key="item.id">
              <td v-for="f in fields" :key="f">
                {{
                  item.labels[f] ??
                  (f === "is_teacher"
                    ? item[f]
                      ? "Ya"
                      : "Tidak"
                    : (item[f] ?? "—"))
                }}
              </td>
              <td v-if="archived">Diarsipkan</td>
              <td v-else>
                <button @click="open(item)">Edit</button
                ><button class="danger" @click="open(item, true)">
                  {{ period || section === "teachings" ? "Arsipkan" : "Hapus" }}
                </button>
              </td>
            </tr>
            <tr v-if="!result.total">
              <td :colspan="fields.length + 1">Tidak ada data.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <footer>
        <span
          >{{ result.total }} data · {{ page }} / {{ result.last_page }}</span
        >
        <button
          :disabled="page <= 1"
          @click="
            page--;
            load();
          "
        >
          Sebelumnya
        </button>
        <button
          :disabled="page >= result.last_page"
          @click="
            page++;
            load();
          "
        >
          Berikutnya
        </button>
      </footer>
    </template>
    <dialog
      ref="dialog"
      aria-labelledby="master-heading"
      @cancel="busy && $event.preventDefault()"
      @close="form = {}"
    >
      <form v-if="Object.keys(form).length" @submit.prevent="save">
        <h2 id="master-heading">
          {{ deleting ? removal : row ? "Edit" : "Tambah" }} · {{ meta.title }}
        </h2>
        <p v-if="deleting">
          {{ removal }}
          {{ row?.label || Object.values(row?.labels || {}).join(" · ") }} dari
          daftar?
        </p>
        <template v-else>
          <p v-if="period">
            {{
              row
                ? "Ubah tanggal selesai. Buat penugasan baru untuk perpindahan."
                : section === "placements"
                  ? "Jika kosong, tanggal selesai mengikuti akhir tahun ajaran."
                  : "Kosongkan tanggal selesai untuk penugasan tanpa batas akhir."
            }}
          </p>
          <p v-if="fields.includes('person_id')">
            Pilih data dari menu Individu. Satu individu dapat menjadi wali
            sekaligus SDM.
          </p>
          <p v-if="fields.includes('user_id')">
            Hubungkan akun yang sudah ada jika diperlukan. Role tetap diatur di
            Manajemen User.
          </p>
          <template v-for="f in fields" :key="f">
            <label v-if="f === 'is_teacher'" class="check"
              ><input v-model="form[f]" type="checkbox" />Berstatus guru</label
            >
            <template v-else-if="references[f]">
              <div class="field-title">
                {{ titles[f] }} {{ optional(f) ? "(opsional)" : "" }}
              </div>
              <MasterPicker
                v-model="form[f]"
                :field="f"
                :label="row?.labels[f]"
                :disabled="locked(f)"
                :required="!optional(f)"
              />
            </template>
            <label v-else
              >{{ titles[f] }} {{ optional(f) ? "(opsional)" : "" }}
              <input
                v-model="form[f]"
                :type="f.endsWith('_on') ? 'date' : 'text'"
                :required="!optional(f)"
                :readonly="locked(f)"
                maxlength="255"
              />
            </label>
          </template>
        </template>
        <p role="alert">{{ formError }}</p>
        <footer>
          <button type="button" :disabled="busy" @click="dialog?.close()">
            Batal
          </button>
          <button
            class="primary"
            :class="{ remove: deleting }"
            :disabled="busy"
          >
            {{ deleting ? removal : "Simpan" }}
          </button>
        </footer>
      </form>
    </dialog>
  </section>
</template>
