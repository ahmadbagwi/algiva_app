<script setup lang="ts">
import type {
  Registry,
  Instrument,
  Indicator,
  Group,
  QuestionType,
} from "~/utils/assessment";
const api = useApi();
const catalog = ref<Registry>(),
  current = ref<Instrument>();
const code = ref(""),
  search = ref(""),
  busy = ref(false),
  error = ref(""),
  message = ref(""),
  preview = ref(false);
const path = "assessments";
const editable = computed(() => current.value?.status === "draft");
const filtered = computed(() =>
  catalog.value?.templates.filter((t) =>
    [t.code, ...t.versions.map((v) => v.name)]
      .join(" ")
      .toLowerCase()
      .includes(search.value.toLowerCase()),
  ),
);
const types: Record<QuestionType, string> = {
  single_choice: "Pilihan tunggal",
  star_rating: "Bintang",
  numeric: "Angka",
  textarea: "Narasi",
};
const means = {
  indicator: "Per indikator",
  core_value: "Per Core Value",
  overall: "Keseluruhan",
};
const copy = <T,>(data: T): T => JSON.parse(JSON.stringify(data));
const baseline = ref("");
function open(v?: Instrument) {
  current.value = v;
  code.value = v?.template?.code || "";
  baseline.value = JSON.stringify([code.value, v]);
  preview.value = false;
  error.value = "";
}
const dirty = computed(
  () => JSON.stringify([code.value, current.value]) !== baseline.value,
);
async function run(task: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  error.value = message.value = "";
  try {
    await task();
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
async function refresh() {
  catalog.value = await api<Registry>(path);
}
onMounted(() => run(refresh));
function load(id: string) {
  run(async () => open(await api<Instrument>(path + "/" + id)));
}
function create() {
  message.value = "";
  open({
    number: 1,
    status: "draft",
    revision: 0,
    name: "",
    description: "",
    target: "student",
    grade_id: null,
    rules: copy(catalog.value!.defaults.student!),
    sections: [],
  });
}
function changeTarget() {
  const v = current.value!;
  v.grade_id = null;
  v.rules = copy(catalog.value!.defaults[v.target]!);
  for (const group of v.sections)
    for (const q of group.indicators)
      if (q.type === "numeric")
        q.scale =
          v.target === "staff"
            ? null
            : copy(catalog.value!.defaults.staff!.scale);
}
function addGroup() {
  const items = current.value!.sections;
  let n = items.length + 1;
  while (items.some((s) => s.key === "group_" + n)) n++;
  items.push({
    key: "group_" + n,
    name: "",
    description: "",
    position: n,
    active: true,
    parent: null,
    indicators: [],
  });
}
function configure(q: Indicator) {
  q.options = [];
  q.scale = null;
  if (q.type === "single_choice")
    q.options = Object.entries(catalog.value!.choices).map(
      ([value, label], i) => ({ value, label, score: i + 1, position: i + 1 }),
    );
  if (q.type === "star_rating")
    q.options = catalog.value!.stars.map((label, i) => ({
      label,
      value: String(i + 1),
      score: i + 1,
      position: i + 1,
    }));
  if (q.type === "numeric" && current.value!.target === "student")
    q.scale = copy(catalog.value!.defaults.staff!.scale);
}
function moveQuestion(source: Group, index: number, event: Event) {
  const target = current.value?.sections.find(
    (s) => s.key === (event.target as HTMLSelectElement).value,
  );
  if (target && source !== target) {
    const [item] = source.indicators.splice(index, 1);
    if (item) target.indicators.push(item);
  }
}
function addQuestion(s: Group) {
  const v = current.value!;
  const stage = catalog.value!.grades.find((g) => g.id === v.grade_id)?.stage
    .name;
  const q: Indicator = {
    key: "",
    name: "",
    description: "",
    position: s.indicators.length + 1,
    active: true,
    required: true,
    type:
      v.target === "staff"
        ? "numeric"
        : stage === "SD"
          ? "star_rating"
          : "single_choice",
    options: [],
    weight: null,
    scale: null,
  };
  configure(q);
  s.indicators.push(q);
}
function back() {
  if (!dirty.value || confirm("Tinggalkan perubahan yang belum disimpan?"))
    open();
}
function removeGroup(index: number) {
  if (confirm("Hapus kategori dan indikatornya?"))
    current.value!.sections.splice(index, 1);
}
function action(op: string) {
  const v = current.value!;
  if (
    op !== "save" &&
    !confirm(
      (
        {
          publish:
            "Pastikan semua indikator resmi dan skala sudah diperiksa. Terbitkan dan arsipkan versi terbit sebelumnya?",
          archive: "Arsipkan versi ini?",
          discard: "Hapus draf beserta isinya?",
          toggle: "Ubah status aktif template?",
        } as Record<string, string>
      )[op] || "Salin versi ini sebagai draf baru?",
    )
  )
    return;
  run(async () => {
    const endpoint = v.id ? path + "/" + v.id + "/" + op : path;
    const result = await api<Instrument>(
      endpoint,
      "POST",
      op === "save" ? { ...v, code: code.value } : { revision: v.revision },
    );
    open(["discard", "toggle"].includes(op) ? undefined : result);
    message.value = "Perubahan tersimpan.";
    await refresh();
  });
}
</script>
<template>
  <section class="card builder">
    <p v-if="busy">Memproses…</p>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="message" role="status">{{ message }}</p>
    <template v-if="catalog && !current">
      <div class="line">
        <input
          type="search"
          v-model="search"
          placeholder="Cari kode atau nama"
          aria-label="Cari asesmen"
        /><button class="primary" @click="create" :disabled="busy">
          Tambah template
        </button>
      </div>
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Target</th>
            <th>Status</th>
            <th>Versi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="t in filtered" :key="t.code">
            <td>{{ t.code }}</td>
            <td>{{ t.versions[0]?.name }}</td>
            <td>{{ t.versions[0]?.grade_label || "SDM" }}</td>
            <td>{{ t.active ? "Aktif" : "Nonaktif" }}</td>
            <td>
              <button
                v-for="v in t.versions"
                :key="v.id"
                :disabled="busy"
                @click="load(v.id!)"
              >
                v{{ v.number }} · {{ v.status }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </template>
    <template v-if="current && catalog">
      <div class="line">
        <button :disabled="busy" @click="back()">Kembali</button>
        <strong
          >{{ code }} · v{{ current.number }} · {{ current.status }}</strong
        >
        <button @click="preview = !preview">
          {{ preview ? "Definisi" : "Pratinjau" }}
        </button>
        <button
          v-if="editable"
          class="primary"
          :disabled="busy"
          @click="action('save')"
        >
          Simpan draf
        </button>
        <template v-if="current.id">
          <button
            v-if="editable"
            :disabled="busy || dirty"
            @click="action('publish')"
          >
            Terbitkan
          </button>
          <button v-if="editable" :disabled="busy" @click="action('discard')">
            Hapus draf
          </button>
          <button v-else :disabled="busy" @click="action('copy')">
            Buat versi baru
          </button>
          <button
            v-if="current.status === 'published'"
            :disabled="busy"
            @click="action('archive')"
          >
            Arsipkan
          </button>
          <button :disabled="busy || dirty" @click="action('toggle')">
            {{ current.template?.active ? "Nonaktifkan" : "Aktifkan" }} template
          </button>
        </template>
      </div>
      <AssessmentPreview v-if="preview" :version="current" />
      <fieldset v-else :disabled="!editable || busy">
        <div class="line">
          <label
            >Kode<input v-model.trim="code" :disabled="!!current.id"
          /></label>
          <label>Nama asesmen<input v-model="current.name" /></label>
          <label
            >Target<select v-model="current.target" @change="changeTarget">
              <option value="student">Siswa</option>
              <option value="staff">SDM</option>
            </select></label
          >
          <label v-if="current.target === 'student'"
            >Jenjang / tingkat<select v-model="current.grade_id">
              <option :value="null">Pilih tingkat</option>
              <option v-for="g in catalog.grades" :key="g.id" :value="g.id">
                {{ g.stage.name }} / {{ g.name }}
              </option>
            </select></label
          >
        </div>
        <label>Deskripsi<textarea v-model="current.description" /></label>
        <div class="line">
          Jenis penilai
          <label
            v-for="r in current.target === 'student'
              ? ['teacher']
              : ['self', 'manager']"
            :key="r"
            ><input
              type="checkbox"
              v-model="current.rules.raters"
              :value="r"
            />{{
              r === "teacher" ? "Guru" : r === "self" ? "Self" : "Manager"
            }}</label
          >
        </div>
        <p v-if="current.target === 'student'">
          Metode perkembangan semester · Tanpa agregasi. SD wajib memiliki
          narasi aktif dengan kode sosial_emosional.
        </p>
        <template v-else>
          <h3>ABS · Skala bersama</h3>
          <AssessmentScale
            v-if="current.rules.scale"
            :scale="current.rules.scale"
          />
          <div class="line">
            <label
              v-for="(weight, component) in current.rules.components"
              :key="component"
              >Semester {{ String(component).replace(":", " · ") }} ({{
                weight
              }}%)</label
            >
          </div>
          <div class="line">
            Rata-rata
            <label v-for="(label, key) in means" :key="key"
              ><input
                type="checkbox"
                v-model="current.rules.means"
                :value="key"
              />{{ label }}</label
            >
          </div>
        </template>
        <h3>Kategori dan indikator</h3>
        <p>
          Pertahankan kode indikator untuk membandingkan versi. Urutan berlaku
          setelah disimpan dan saat pratinjau.
        </p>
        <details v-for="(s, index) in current.sections" :key="index">
          <summary>
            {{ s.position }} · {{ s.name || "Kategori baru" }} ({{
              s.indicators.length
            }})
          </summary>
          <div class="line">
            <label>Nama kategori<input v-model="s.name" /></label>
            <label
              >Induk<select v-model="s.parent">
                <option :value="null">Tanpa induk</option>
                <option
                  v-for="other in current.sections.filter((x) => x !== s)"
                  :key="other.key"
                  :value="other.key"
                >
                  {{ other.name }}
                </option>
              </select></label
            >
            <label
              >Urutan<input type="number" min="0" v-model.number="s.position"
            /></label>
            <label><input type="checkbox" v-model="s.active" />Aktif</label>
            <button
              :disabled="current.sections.some((x) => x.parent === s.key)"
              @click="removeGroup(index)"
            >
              Hapus kategori
            </button>
          </div>
          <label>Narasi kategori<textarea v-model="s.description" /></label>
          <fieldset v-for="(q, n) in s.indicators" :key="n">
            <legend>Indikator {{ n + 1 }}</legend>
            <label
              >Kategori indikator<select
                :value="s.key"
                @change="moveQuestion(s, n, $event)"
              >
                <option
                  v-for="group in current.sections"
                  :key="group.key"
                  :value="group.key"
                >
                  {{ group.name }}
                </option>
              </select></label
            >
            <div class="line">
              <label
                >Kode indikator<input
                  v-model.trim="q.key"
                  placeholder="contoh_1"
              /></label>
              <label>Nama / pertanyaan<input v-model="q.name" /></label>
              <label
                >Tipe jawaban<select v-model="q.type" @change="configure(q)">
                  <option v-for="(label, key) in types" :key="key" :value="key">
                    {{ label }}
                  </option>
                </select></label
              >
              <label
                >Urutan<input type="number" min="0" v-model.number="q.position"
              /></label>
              <label
                >Bobot opsional<input
                  type="number"
                  min="0"
                  step="any"
                  v-model.number="q.weight"
              /></label>
              <label><input type="checkbox" v-model="q.active" />Aktif</label>
              <label><input type="checkbox" v-model="q.required" />Wajib</label>
            </div>
            <label>Deskripsi<input v-model="q.description" /></label>
            <AssessmentScale v-if="q.scale" :scale="q.scale" />
            <template v-if="['single_choice', 'star_rating'].includes(q.type)">
              <div v-for="(o, j) in q.options" :key="j" class="line">
                <label>Label<input v-model="o.label" /></label>
                <label>Value<input v-model="o.value" /></label>
                <label
                  >Nilai internal<input
                    type="number"
                    step="any"
                    v-model.number="o.score"
                /></label>
                <label
                  >Urutan<input
                    type="number"
                    min="0"
                    v-model.number="o.position"
                /></label>
                <button @click="q.options.splice(j, 1)">Hapus opsi</button>
              </div>
              <button
                @click="
                  q.options.push({
                    label: '',
                    value: '',
                    score: q.options.length + 1,
                    position: q.options.length + 1,
                  })
                "
              >
                Tambah opsi
              </button>
            </template>
            <button @click="s.indicators.splice(n, 1)">Hapus indikator</button>
          </fieldset>
          <button @click="addQuestion(s)">Tambah indikator</button>
        </details>
        <button @click="addGroup">Tambah kategori</button>
      </fieldset>
    </template>
  </section>
</template>
<style scoped>
.builder {
  padding: 18px;
  overflow: auto;
}
.builder :deep(.line) {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  margin: 10px 0;
}
fieldset,
details {
  border: 1px solid #ddd;
  padding: 12px;
  min-width: 0;
  margin: 12px 0;
}
summary {
  cursor: pointer;
  font-weight: 600;
}
.builder :deep(input[type="checkbox"]) {
  width: auto;
}
.builder :deep(input[type="number"]) {
  max-width: 100px;
}
button {
  margin: 4px;
  padding: 7px 10px;
  border: 1px solid #ddd;
}
</style>
