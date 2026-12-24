<script setup lang="ts">
const emit = defineEmits(["changed"]);
const api = useApi(),
  data = ref<any>(),
  kind = ref("periods"),
  row = ref<any>(),
  error = ref(""),
  busy = ref(false),
  preview = ref(false),
  sample = ref<any>({});
const core = ["full_name", "birth_date", "address"];
const field = (key = "", label = "", type = "text") => ({
  key,
  label,
  type,
  active: true,
  required: true,
  extensions: ["jpg", "png"],
  max_files: 1,
  max_kb: 1024,
  options: [],
});
const versions = computed(() =>
  data.value.templates.flatMap((t: any) => t.versions),
);
const list = computed(() =>
  kind.value === "offers"
    ? data.value.periods.flatMap((p: any) => p.offers)
    : data.value[kind.value],
);
function offerName(o: any) {
  const version = versions.value.find((v: any) => v.id === o.version_id);
  return [
    data.value.periods.find((p: any) => p.id === o.period_id)?.name,
    version?.name + " v" + version?.number,
    data.value.grades.find((g: any) => g.id === o.grade_id)?.name,
    rupiah(o.price),
  ].join(" · ");
}
async function load() {
  try {
    data.value = await api("psb/setup");
  } catch (e: any) {
    error.value = e.message;
  }
}
onMounted(load);
function edit(item?: any) {
  preview.value = false;
  error.value = "";
  row.value = item
    ? JSON.parse(JSON.stringify(item))
    : {
        active: true,
        name: "",
        draft: [
          field("full_name", "Nama lengkap"),
          field("birth_date", "Tanggal lahir", "date"),
          field("address", "Alamat", "textarea"),
        ],
      };
  if (item && kind.value === "periods")
    for (const f of ["opens_at", "closes_at", "deadline"])
      row.value[f] = localDate(item[f]);
}
function move(i: number, dir: number) {
  const fields = row.value.draft;
  fields.splice(i + dir, 0, ...fields.splice(i, 1));
}
function showPreview() {
  sample.value = Object.fromEntries(
    row.value.draft
      .filter((f: any) => f.type === "checkbox")
      .map((f: any) => [f.key, []]),
  );
  preview.value = !preview.value;
}
async function write(mode: string, item: any) {
  if (mode === "delete" && !confirm("Hapus data yang belum digunakan?")) return;
  busy.value = true;
  error.value = "";
  try {
    const payload =
      kind.value === "templates"
        ? { name: item.name, draft: item.draft, publish: mode === "publish" }
        : kind.value === "periods"
          ? {
              name: item.name,
              year_id: item.year_id,
              active: item.active,
              opens_at: item.opens_at,
              closes_at: item.closes_at,
              deadline: item.deadline,
            }
          : {
              period_id: item.period_id,
              version_id: item.version_id,
              grade_id: item.grade_id,
              price: item.price,
              active: item.active,
            };
    await api(
      "psb/setup/" + kind.value + (item.id ? "/" + item.id : ""),
      mode === "delete" ? "DELETE" : item.id ? "PUT" : "POST",
      mode === "delete" ? undefined : payload,
    );
    row.value = null;
    await load();
    emit("changed");
  } catch (e: any) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <section class="card psb-box">
    <div class="psb-tabs">
      <button
        v-for="(v, k) in {
          periods: 'Periode',
          templates: 'Form Builder',
          offers: 'Formulir dan tarif',
        }"
        :key="k"
        :class="{ primary: k === kind }"
        @click="
          kind = k;
          row = null;
          error = '';
        "
      >
        {{ v }}
      </button>
    </div>
    <template v-if="data">
      <template v-if="!row">
        <button @click="edit()">＋ Tambah</button>
        <div class="psb-line" v-for="item in list" :key="item.id">
          <div>
            <strong>{{ item.name || offerName(item) }}</strong>
            <p v-if="kind === 'periods'">
              {{ wib(item.opens_at) }} – {{ wib(item.closes_at) }} · Batas kirim
              {{ wib(item.deadline) }}
            </p>
            <small>{{
              kind === "templates"
                ? item.versions.length + " versi terbit"
                : item.active
                  ? "Aktif"
                  : "Nonaktif"
            }}</small>
          </div>
          <div>
            <button @click="edit(item)">Edit</button
            ><button
              class="danger"
              :disabled="busy"
              @click="write('delete', item)"
            >
              Hapus
            </button>
          </div>
        </div>
      </template>
      <template v-else>
        <label v-if="kind !== 'offers'">Nama<input v-model="row.name" /></label>
        <label class="check" v-if="kind !== 'templates'"
          ><input type="checkbox" v-model="row.active" />Aktif</label
        >
        <div v-if="kind === 'periods'" class="psb-grid">
          <label
            >Tahun ajaran<select v-model="row.year_id">
              <option v-for="y in data.years" :key="y.id" :value="y.id">
                {{ y.name }}
              </option>
            </select></label
          >
          <label
            v-for="(label, key) in {
              opens_at: 'Buka',
              closes_at: 'Tutup',
              deadline: 'Batas kirim',
            }"
            :key="key"
            >{{ label }} (WIB)<input type="datetime-local" v-model="row[key]"
          /></label>
        </div>
        <div class="psb-grid" v-else-if="kind === 'offers'">
          <label
            >Periode<select v-model="row.period_id">
              <option v-for="p in data.periods" :key="p.id" :value="p.id">
                {{ p.name }}
              </option>
            </select></label
          >
          <label
            >Versi terbit<select v-model="row.version_id">
              <option v-for="v in versions" :key="v.id" :value="v.id">
                {{ v.name }} · v{{ v.number }}
              </option>
            </select></label
          >
          <label
            >Tingkat tujuan<select v-model="row.grade_id">
              <option v-for="g in data.grades" :key="g.id" :value="g.id">
                {{ g.stage.name }} · {{ g.name }}
              </option>
            </select></label
          >
          <label
            >Harga satuan (Rp)<input
              type="number"
              min="1"
              v-model.number="row.price"
          /></label>
        </div>
        <template v-else>
          <button @click="showPreview">
            {{ preview ? "Kembali ke editor" : "Pratinjau" }}
          </button>
          <PsbFields
            v-if="preview"
            :fields="row.draft"
            :answers="sample"
            preview
          />
          <template v-else>
            <p>
              Urutan berikut menjadi urutan formulir. Tiga kunci inti digunakan
              saat konversi siswa.
            </p>
            <details class="psb-field" v-for="(f, i) in row.draft" :key="i">
              <summary>
                {{ Number(i) + 1 }} · {{ f.label || "Field baru" }} ·
                {{ f.type }}
              </summary>
              <div class="psb-grid">
                <label>Label<input v-model="f.label" /></label>
                <label
                  >Kunci<input
                    v-model.trim="f.key"
                    :readonly="core.includes(f.key)"
                /></label>
                <label
                  >Tipe<select
                    v-model="f.type"
                    :disabled="core.includes(f.key)"
                  >
                    <option
                      v-for="t in [
                        'text',
                        'textarea',
                        'date',
                        'number',
                        'email',
                        'select',
                        'radio',
                        'checkbox',
                        'file',
                        'image',
                      ]"
                      :key="t"
                    >
                      {{ t }}
                    </option>
                  </select></label
                >
                <label>Placeholder<input v-model="f.placeholder" /></label>
                <label>Deskripsi<textarea v-model="f.description" /></label>
                <label v-if="['radio', 'checkbox', 'select'].includes(f.type)"
                  >Pilihan, satu per baris<textarea
                    :value="f.options.join('\n')"
                    @change="
                      f.options = ($event.target as HTMLTextAreaElement).value
                        .split('\n')
                        .map((s) => s.trim())
                        .filter(Boolean)
                    "
                  />
                </label>
                <template v-if="['file', 'image'].includes(f.type)">
                  <label
                    >Jumlah maksimum<input
                      type="number"
                      min="1"
                      max="10"
                      v-model.number="f.max_files"
                  /></label>
                  <label
                    >Batas per file (KB)<input
                      type="number"
                      min="1"
                      max="10240"
                      v-model.number="f.max_kb"
                  /></label>
                  <div>
                    <label
                      class="check"
                      v-for="ext in ['jpg', 'jpeg', 'png', 'pdf']"
                      :key="ext"
                      ><input
                        type="checkbox"
                        v-model="f.extensions"
                        :value="ext"
                      />{{ ext }}</label
                    >
                  </div>
                </template>
                <template
                  v-if="['number', 'text', 'textarea'].includes(f.type)"
                >
                  <label
                    >Minimum (nilai atau panjang)<input
                      type="number"
                      v-model.number="f.min" /></label
                  ><label
                    >Maksimum<input type="number" v-model.number="f.max"
                  /></label>
                </template>
                <label class="check"
                  ><input
                    type="checkbox"
                    v-model="f.required"
                    :disabled="core.includes(f.key)"
                  />Wajib</label
                >
                <label class="check"
                  ><input
                    type="checkbox"
                    v-model="f.active"
                    :disabled="core.includes(f.key)"
                  />Aktif</label
                >
              </div>
              <button :disabled="!i" @click="move(Number(i), -1)">↑ Naik</button
              ><button
                :disabled="Number(i) === row.draft.length - 1"
                @click="move(Number(i), 1)"
              >
                ↓ Turun
              </button>
              <button
                v-if="!core.includes(f.key)"
                class="danger"
                @click="row.draft.splice(i, 1)"
              >
                Hapus field
              </button>
            </details>
            <button @click="row.draft.push(field())">＋ Tambah field</button>
          </template>
        </template>
        <footer>
          <button @click="row = null">Batal</button
          ><button :disabled="busy" @click="write('save', row)">
            {{ kind === "templates" ? "Simpan draf" : "Simpan" }}</button
          ><button
            v-if="kind === 'templates'"
            class="primary"
            :disabled="busy"
            @click="write('publish', row)"
          >
            Terbitkan versi baru
          </button>
        </footer>
      </template>
    </template>
    <p role="alert">{{ error }}</p>
  </section>
</template>
