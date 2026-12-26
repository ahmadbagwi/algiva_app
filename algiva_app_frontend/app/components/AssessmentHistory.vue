<script setup lang="ts">
import type { AbsCalculation } from "~/utils/abs";
import type { Named, TaskRow } from "~/utils/assignments";
type Stats = {
  participants: number;
  total: number;
  active: number;
  cancelled: number;
  pending: number;
  drafts: number;
  finals: number;
  overdue: number;
  percent: number | null;
};
type Page<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
};
type Task = TaskRow & {
  code: string;
  student_id: string | null;
  version_id: string;
  finalized_at: string | null;
  overdue: boolean;
};
type Recap = {
  summary: Stats;
  groups: Page<Stats & { template: string; period: string; period_id: string }>;
  tasks: Page<Task>;
};
type Value = {
  value: string | number;
  label: string | null;
  stars: number | null;
};
type Detail = {
  calculation: AbsCalculation | null;
  full_access: boolean;
  comparable: boolean;
  columns: Record<string, Task>;
  rows: {
    id: string;
    category: string;
    description: string;
    indicator: string;
    values: Record<string, Value | null>;
  }[];
};
const api = useApi(),
  user = useAccount();
const target = ref(canHistory(user.value, "student") ? "student" : "staff");
const student = computed(() => target.value === "student");
const path = computed(() => "history/" + target.value);
const filters = ref<Record<string, string>>({}),
  applied = ref<Record<string, string>>({});
const labels: Record<string, string> = {
  year_id: "Tahun ajaran",
  semester_id: "Semester",
  period_id: "Periode",
  template_id: "Template",
  version_id: "Versi",
  stage_id: "Jenjang",
  grade_id: "Tingkat",
  classroom_id: "Kelas",
};
const states: Record<string, string> = {
  pending: "Belum dimulai",
  in_progress: "Draf · belum resmi",
  completed: "Final",
  cancelled: "Dibatalkan",
  overdue: "Lewat tenggat",
};
const metrics: Record<keyof Stats, string> = {
  participants: "Peserta",
  total: "Penugasan",
  active: "Aktif",
  pending: "Belum dimulai",
  drafts: "Draf",
  finals: "Final",
  cancelled: "Dibatalkan",
  overdue: "Lewat tenggat",
  percent: "Progres",
};
const options = ref<Record<string, Named[]>>({}),
  recap = ref<Recap>(),
  detail = ref<Detail>(),
  first = ref<Task>();
const busy = ref(false),
  error = ref("");
const keys = computed(() =>
  student.value ? Object.keys(detail.value?.columns ?? {}) : [...absComponents],
);
function state(t?: Task) {
  return t
    ? (states[t.status] ?? states.pending)
    : detail.value?.full_access
      ? "Belum ditugaskan"
      : "Tidak tersedia dalam akses Anda";
}
function title(k: string) {
  return student.value
    ? "Periode " + k.toUpperCase()
    : "Semester " + k[0] + " " + taskKinds[k.slice(2)];
}
function format(v?: Value | null) {
  if (!v) return "—";
  return (
    (v.stars ? "★".repeat(v.stars) : String(v.value)) +
    (v.label ? " · " + v.label : "")
  );
}
function metric(s: Stats, k: keyof Stats) {
  return k === "percent" ? (s.percent === null ? "—" : s.percent + "%") : s[k];
}
async function run(work: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  error.value = "";
  try {
    await work();
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
function list(page = 1, group = 1, reset = false) {
  return run(async () => {
    if (reset) {
      options.value = await api<Record<string, Named[]>>(
        path.value + "/options",
      );
    }
    const query = new URLSearchParams({
      ...applied.value,
      page: String(page),
      group_page: String(group),
    });
    recap.value = await api<Recap>(path.value + "?" + query);
  });
}
function apply() {
  applied.value = Object.fromEntries(
    Object.entries(filters.value).filter(([, v]) => !!v),
  );
  list();
}
function switchTo(next: string) {
  person.value = "";
  target.value = next;
  first.value = undefined;
  detail.value = undefined;
  filters.value = {};
  applied.value = {};
  recap.value = undefined;
  options.value = {};
  list(1, 1, true);
}
const person = ref("");
function focusPerson(t: Task) {
  first.value = undefined;
  person.value = t.participant + " · " + t.code;
  filters.value = student.value
    ? { student_id: t.student_id! }
    : { employee_id: t.employee_id! };
  apply();
}
function choose(t: Task) {
  person.value = "";
  first.value = t;
  filters.value = { student_id: t.student_id!, status: "completed" };
  apply();
}
function open(t: Task, compare = false) {
  run(async () => {
    detail.value = await api<Detail>(
      path.value + "/" + (compare ? first.value!.id + "/" : "") + t.id,
    );
  });
}
onMounted(() => list(1, 1, true));
</script>
<template>
  <section class="card history">
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="busy" role="status">Memuat…</p>
    <fieldset :disabled="busy">
      <template v-if="detail">
        <button @click="detail = undefined">Kembali ke riwayat</button>
        <h3>
          {{ Object.values(detail.columns)[0]?.participant }} ·
          {{ student ? "Hasil siswa" : "ABS tahunan" }}
        </h3>
        <p
          v-if="
            !student &&
            keys.some((k) => detail?.columns[k]?.status !== 'completed')
          "
        >
          {{
            detail.full_access
              ? "Penilaian Belum Lengkap"
              : "Hanya komponen dalam cakupan akses Anda yang ditampilkan."
          }}
        </p>
        <p v-if="!detail.comparable" role="status">
          Versi instrumen berbeda. Indikator ditampilkan terpisah dan tidak
          dibandingkan langsung.
        </p>
        <div v-for="k in keys" :key="k">
          <strong>{{ title(k) }} · {{ state(detail.columns[k]) }}</strong>
          <template v-for="t in [detail.columns[k]]" :key="t?.id">
            <p v-if="t">
              {{ t.snapshot.year }} · {{ t.snapshot.semester }} ·
              {{ t.snapshot.period }} · {{ t.snapshot.template }} v{{
                t.snapshot.version
              }}
              ·
              <template v-if="student"
                >{{ t.snapshot.grade }} ·
                {{ t.snapshot.classroom }} · </template
              >{{ t.assessor }}
              <template v-if="t.finalized_at"
                >· Final {{ displayWib(t.finalized_at) }} WIB</template
              >
            </p>
          </template>
        </div>
        <p v-if="!student && detail.calculation">
          Aturan {{ detail.calculation.rule_version }} · Dihitung
          {{ displayWib(detail.calculation.calculated_at) }} WIB
        </p>
        <p>— berarti tidak ada nilai final yang dapat ditampilkan.</p>
        <div class="scroll">
          <table>
            <thead>
              <tr>
                <th>{{ student ? "Kategori" : "Core Value" }}</th>
                <th v-if="!student">Deskripsi budaya</th>
                <th>Indikator</th>
                <th v-for="k in keys" :key="k">{{ title(k) }}</th>
                <th v-if="!student">Skor akhir indikator</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in detail.rows" :key="row.id">
                <td>{{ row.category }}</td>
                <td v-if="!student">{{ row.description }}</td>
                <td>{{ row.indicator }}</td>
                <td v-for="k in keys" :key="k">
                  {{
                    !detail.comparable && !(k in row.values)
                      ? "Tidak sebanding"
                      : format(row.values[k])
                  }}
                </td>
                <td v-if="!student">{{ scoreLabel(detail, row.id) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
      <template v-else>
        <div class="line">
          <button
            v-if="canHistory(user, 'student')"
            :class="{ primary: student }"
            @click="switchTo('student')"
          >
            Siswa
          </button>
          <button :class="{ primary: !student }" @click="switchTo('staff')">
            SDM ABS
          </button>
        </div>
        <form class="line" @submit.prevent="apply">
          <label v-for="(items, key) in options" :key="key"
            >{{ labels[key]
            }}<select v-model="filters[key]">
              <option :value="undefined">Semua</option>
              <option v-for="i in items" :value="i.id" :key="i.id">
                {{ i.name }}
              </option>
            </select></label
          >
          <label v-if="!student"
            >Jenis penilai<select v-model="filters.kind">
              <option :value="undefined">Semua</option>
              <option value="self">Self</option>
              <option value="manager">Manager</option>
            </select></label
          >
          <label
            >Status<select v-model="filters.status">
              <option :value="undefined">Semua</option>
              <option v-for="(label, k) in states" :key="k" :value="k">
                {{ label }}
              </option>
            </select></label
          >
          <label
            >Nama {{ student ? "siswa" : "SDM"
            }}<input type="search" v-model.trim="filters.participant"
          /></label>
          <label
            >{{ student ? "Guru" : "Penilai Self / Manager"
            }}<input type="search" v-model.trim="filters.assessor"
          /></label>
          <button class="primary">Terapkan</button
          ><button type="button" @click="switchTo(target)">Reset</button>
        </form>
        <p v-if="person">
          Riwayat {{ person }} ·
          <button @click="switchTo(target)">Semua peserta</button>
        </p>
        <p v-if="first">
          Pilih periode kedua untuk {{ first.participant }} ·
          {{ first.snapshot.period }}.
          <button @click="switchTo(target)">Batalkan pilihan</button>
        </p>
        <template v-if="recap">
          <h3>Rekap pelaksanaan</h3>
          <p>
            Progres menunjukkan jumlah final dibagi penugasan aktif dalam
            filter. Penugasan batal dikecualikan.
          </p>
          <div class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Template dan periode</th>
                  <th v-for="(label, k) in metrics" :key="k">{{ label }}</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Semua pilihan</td>
                  <td v-for="(_, k) in metrics" :key="k">
                    <strong>{{ metric(recap.summary, k) }}</strong>
                  </td>
                </tr>
                <tr v-for="g in recap.groups.data" :key="g.period_id">
                  <td>{{ g.template }} · {{ g.period }}</td>
                  <td v-for="(_, k) in metrics" :key="k">{{ metric(g, k) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="recap.groups.last_page > 1">
            <button
              :disabled="recap.groups.current_page === 1"
              @click="
                list(recap.tasks.current_page, recap.groups.current_page - 1)
              "
            >
              Sebelumnya
            </button>
            {{ recap.groups.current_page }} / {{ recap.groups.last_page }}
            <button
              :disabled="recap.groups.current_page === recap.groups.last_page"
              @click="
                list(recap.tasks.current_page, recap.groups.current_page + 1)
              "
            >
              Berikutnya
            </button>
          </div>
          <h3>Riwayat · {{ recap.tasks.total }} penugasan</h3>
          <p v-if="!recap.tasks.total">
            Tidak ada penugasan untuk pilihan ini.
          </p>
          <div v-else class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Peserta</th>
                  <th>Periode</th>
                  <th>Instrumen</th>
                  <th>Penilai</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="t in recap.tasks.data" :key="t.id">
                  <td>
                    <button
                      @click="focusPerson(t)"
                      title="Riwayat seluruh periode"
                    >
                      {{ t.participant }} · {{ t.code }}
                    </button>
                    <div v-if="student">
                      {{ t.snapshot.grade }} · {{ t.snapshot.classroom }}
                    </div>
                  </td>
                  <td>
                    {{ t.snapshot.year }} · {{ t.snapshot.semester }} ·
                    {{ t.snapshot.period }}
                  </td>
                  <td>{{ t.snapshot.template }} v{{ t.snapshot.version }}</td>
                  <td>{{ taskKinds[t.kind] }} · {{ t.assessor }}</td>
                  <td>
                    {{ state(t) }} <span v-if="t.overdue">· Lewat tenggat</span>
                    <div v-if="t.finalized_at">
                      {{ displayWib(t.finalized_at) }} WIB
                    </div>
                  </td>
                  <td>
                    <template v-if="student && t.status === 'completed'"
                      ><button @click="open(t)">Detail</button>
                      <button v-if="!first" @click="choose(t)">
                        Pilih untuk dibandingkan
                      </button>
                      <button
                        v-else-if="
                          first.student_id === t.student_id &&
                          first.period_id !== t.period_id
                        "
                        @click="open(t, true)"
                      >
                        Bandingkan
                      </button></template
                    >
                    <button
                      v-if="!student && t.status !== 'cancelled'"
                      @click="open(t)"
                    >
                      Rekap tahunan
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="recap.tasks.last_page > 1">
            <button
              :disabled="recap.tasks.current_page === 1"
              @click="
                list(recap.tasks.current_page - 1, recap.groups.current_page)
              "
            >
              Sebelumnya
            </button>
            {{ recap.tasks.current_page }} / {{ recap.tasks.last_page }}
            <button
              :disabled="recap.tasks.current_page === recap.tasks.last_page"
              @click="
                list(recap.tasks.current_page + 1, recap.groups.current_page)
              "
            >
              Berikutnya
            </button>
          </div>
        </template></template
      >
    </fieldset>
  </section>
</template>
<style scoped>
.history {
  padding: 16px;
  min-width: 0;
}
fieldset {
  min-width: 0;
  border: 0;
  padding: 0;
  margin: 0;
}
.line {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  align-items: end;
  margin-bottom: 15px;
}
label {
  max-width: 100%;
  width: 190px;
}
select,
input {
  width: 100%;
  padding: 8px;
}
button {
  margin: 3px;
  padding: 8px;
}
td:last-child,
th:last-child {
  white-space: normal;
  text-align: left;
}
td,
th {
  padding: 10px;
  min-width: 96px;
  white-space: pre-line;
}
td:first-child {
  min-width: 170px;
}
</style>
