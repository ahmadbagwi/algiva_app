<script setup lang="ts">
import type {
  CandidateSet,
  Directory,
  PeriodRow,
  TaskRow,
  WindowRef,
  Participant,
} from "~/utils/assignments";
const { mine } = defineProps<{ mine: boolean }>();
const api = useApi(),
  base = "assignments",
  listing = mine ? base + "/mine" : base;
const user = useAccount();
const responseTask = ref<{ id: string; staff: boolean }>();
function openTask(t: TaskRow) {
  responseTask.value = { id: t.id, staff: t.kind !== "teacher" };
}
const isGuru = computed(() => mine && user.value?.roles.includes("Guru"));
const ownFilters = ref<{
  rooms: { id: string; name: string }[];
  periods: { id: string; name: string }[];
}>({ rooms: [], periods: [] });
function formAction(t: TaskRow) {
  if (t.status === "cancelled") return "";
  if (!mine)
    return t.status === "completed" &&
      user.value?.permissions.includes("assessment.results")
      ? "Lihat Hasil"
      : "";
  if (
    t.kind === "teacher"
      ? !isGuru.value
      : !user.value?.roles.some((r) => ["Guru", "Manager", "SDM"].includes(r))
  )
    return "";
  if (t.status === "completed") return "Lihat Hasil";
  if (
    t.status === "scheduled" ||
    !t.period.active ||
    Date.now() > Date.parse(t.ends_at)
  )
    return t.status === "in_progress" ? "Lihat Draf" : "";
  return t.status === "in_progress" ? "Lanjutkan Penilaian" : "Mulai Penilaian";
}
function closeForm() {
  responseTask.value = undefined;
  if (tab.value === "monitor") return;
  run(() => list(page.value.current_page));
}
const monitorYear = ref(""),
  monitorPage = ref(1);
const tab = ref("list"),
  busy = ref(false),
  error = ref(""),
  notice = ref("");
const dir = ref<Directory>({ years: [], rooms: [], periods: [], versions: [] });
const page = ref({
  data: [] as TaskRow[],
  total: 0,
  current_page: 1,
  last_page: 1,
});
const detail = ref<TaskRow>();
const filters = ref<Record<string, string>>({});
const blank = (): WindowRef => ({
  id: "",
  name: "",
  year_id: "",
  semester_id: "",
  version_id: "",
  slot: null,
  active: true,
  starts_at: "",
  ends_at: "",
});
const form = ref(blank());
const periodId = ref(""),
  roomId = ref(""),
  teacher = ref("");
const roster = ref<CandidateSet>({ participants: [] });
const chosen = computed(() =>
  dir.value.periods.find((p) => p.id === periodId.value),
);
const editing = computed(() =>
  dir.value.periods.find((p) => p.id === form.value.id),
);
const versions = computed(() => {
  const list = dir.value.versions;
  const v = editing.value?.version;
  return v && !list.some((i) => i.id === v.id) ? [...list, v] : list;
});
const course = computed(() =>
  versions.value.find((v) => v.id === form.value.version_id),
);
const selected = computed(() =>
  roster.value.participants.filter((p) => p.checked),
);
const rooms = computed(() =>
  dir.value.rooms.filter(
    (r) =>
      r.grade_id === chosen.value?.version.grade_id &&
      r.year_id === chosen.value?.year_id,
  ),
);
const templates = computed(() =>
  Array.from(
    new Map(
      dir.value.periods.map((p) => [p.version.template_id, p.version.name]),
    ),
  ),
);
const stages = computed(() =>
  Array.from(
    new Map(dir.value.rooms.map((r) => [r.grade.stage.id, r.grade.stage.name])),
  ),
);
const raters = computed(
  () =>
    roster.value.teachers ||
    roster.value.participants.find((p) => p.id === detail.value?.employee_id)
      ?.managers ||
    [],
);
const change = ref({ reason: "", rater_id: "", starts_at: "", ends_at: "" });
const historyLabels: Record<string, string> = {
  started: "Mulai mengisi",
  finalized: "Finalisasi",
  created: "Dibuat",
  schedule: "Jadwal tugas",
  period_schedule: "Jadwal periode",
  reassign: "Penilai",
  cancel: "Dibatalkan",
};
async function run(work: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  error.value = notice.value = "";
  try {
    await work();
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
async function directory() {
  if (!mine) dir.value = await api<Directory>(base + "/periods");
}
async function list(n = 1) {
  const params = new URLSearchParams({ ...filters.value, page: String(n) });
  page.value = await api<typeof page.value>(listing + "?" + params);
  tab.value = "list";
}
onMounted(() =>
  run(async () => {
    await directory();
    if (isGuru.value)
      ownFilters.value = await api<typeof ownFilters.value>(
        "student-assessments/filters",
      );
    await list();
  }),
);
function edit(p?: PeriodRow) {
  form.value = p
    ? {
        id: p.id,
        name: p.name,
        year_id: p.year_id,
        semester_id: p.semester_id,
        version_id: p.version_id,
        slot: p.slot,
        active: p.active,
        starts_at: toWib(p.starts_at),
        ends_at: toWib(p.ends_at),
      }
    : blank();
  tab.value = "periods";
  error.value = notice.value = "";
}
function schedule(row: { starts_at: string; ends_at: string }) {
  return {
    starts_at: row.starts_at + ":00+07:00",
    ends_at: row.ends_at + ":00+07:00",
  };
}
function savePeriod() {
  const p = form.value;
  if (
    editing.value?.assignments_count &&
    (p.starts_at !== toWib(editing.value.starts_at) ||
      p.ends_at !== toWib(editing.value.ends_at)) &&
    !confirm(
      "Sesuaikan juga seluruh jadwal tugas yang belum digunakan, termasuk jadwal khusus?",
    )
  )
    return;
  run(async () => {
    await api(
      base + "/periods" + (p.id ? "/" + p.id : ""),
      p.id ? "PUT" : "POST",
      { ...p, ...schedule(p) },
    );
    edit();
    await directory();
    notice.value = "Periode tersimpan.";
  });
}
function remove(p: PeriodRow) {
  if (confirm("Hapus periode yang belum digunakan?"))
    run(async () => {
      await api(base + "/periods/" + p.id, "DELETE");
      edit();
      await directory();
    });
}
function prepare(id = "") {
  tab.value = "new";
  periodId.value = id;
  roomId.value = "";
  teacher.value = "";
  roster.value = { participants: [] };
  error.value = notice.value = "";
  if (chosen.value?.version.target === "staff") loadRoster();
}
async function candidates(period: string, room?: string | null) {
  return await api<CandidateSet>(
    base +
      "/periods/" +
      period +
      "/candidates" +
      (room ? "?classroom_id=" + room : ""),
  );
}
function loadRoster() {
  roster.value = { participants: [] };
  teacher.value = "";
  if (
    !chosen.value ||
    (chosen.value.version.target === "student" && !roomId.value)
  )
    return;
  run(async () => {
    roster.value = await candidates(periodId.value, roomId.value);
    const available = roster.value.teachers?.filter((t) => t.ready);
    if (available?.length === 1) teacher.value = available[0]!.id;
    for (const p of roster.value.participants) {
      if (p.managers) {
        p.self = p.ready;
        const managers = p.managers.filter((m) => m.ready);
        p.manager_id = managers.length === 1 ? managers[0]!.id : "";
      }
    }
  });
}
const valid = (p: Participant) => !p.managers || !!(p.self || p.manager_id);
function assign() {
  if (
    !confirm("Buat tugas untuk " + selected.value.length + " peserta terpilih?")
  )
    return;
  run(async () => {
    const result = await api<{ ids: string[] }>(base, "POST", {
      period_id: periodId.value,
      classroom_id: roomId.value || null,
      teacher_id: teacher.value || null,
      participants: selected.value.map((p) => ({
        id: p.id,
        self: p.self,
        manager_id: p.manager_id || null,
      })),
    });
    filters.value = { period_id: periodId.value };
    await directory();
    await list();
    notice.value = result.ids.length + " tugas dibuat.";
  });
}
async function open(id: string) {
  const task = await api<TaskRow>(listing + "/" + id);
  detail.value = task;
  tab.value = "detail";
  change.value = {
    reason: "",
    rater_id: "",
    starts_at: toWib(task.starts_at),
    ends_at: toWib(task.ends_at),
  };
  roster.value = { participants: [] };
  if (
    !mine &&
    task.kind !== "self" &&
    ["assigned", "scheduled"].includes(task.status)
  )
    roster.value = await candidates(task.period_id, task.classroom_id);
}
function update(action: string) {
  const t = detail.value!;
  if (action === "cancel" && !confirm("Batalkan tugas ini?")) return;
  run(async () => {
    const fields =
      action === "schedule"
        ? schedule(change.value)
        : action === "reassign"
          ? {
              rater_id:
                t.kind === "self" ? t.employee_id : change.value.rater_id,
            }
          : {};
    await api(base + "/" + t.id, "PUT", {
      action,
      reason: change.value.reason,
      ...fields,
    });
    await open(t.id);
    notice.value = "Perubahan tercatat.";
  });
}
</script>
<template>
  <AssessmentForm
    v-if="responseTask"
    :id="responseTask.id"
    :staff="responseTask.staff"
    :mine="mine"
    @close="closeForm"
  />
  <section v-else class="card assignments">
    <p role="alert" v-if="error">{{ error }}</p>
    <p role="status" v-if="notice">{{ notice }}</p>
    <p v-if="busy">Memproses…</p>
    <fieldset :disabled="busy">
      <div class="line">
        <button
          @click="run(() => list(tab === 'detail' ? page.current_page : 1))"
        >
          {{ mine ? "Tugas saya" : "Daftar penugasan" }}
        </button>
        <template v-if="!mine">
          <button
            v-if="user?.permissions.includes('assessment.results')"
            @click="tab = 'monitor'"
          >
            Monitoring ABS
          </button>
          <button @click="edit()">Periode asesmen</button>
          <button class="primary" @click="prepare()">Buat penugasan</button>
        </template>
      </div>
      <StaffMonitor
        v-if="tab === 'monitor' && !mine"
        :years="dir.years"
        v-model:year="monitorYear"
        v-model:page="monitorPage"
        @open="responseTask = { id: $event, staff: true }"
      />
      <template v-if="tab === 'periods'">
        <h3>{{ form.id ? "Edit" : "Tambah" }} periode</h3>
        <form @submit.prevent="savePeriod" class="line">
          <label>Nama periode<input required v-model="form.name" /></label>
          <label
            >Tahun ajaran<select
              required
              v-model="form.year_id"
              :disabled="!!editing?.assignments_count"
              @change="form.semester_id = ''"
            >
              <option value="">Pilih</option>
              <option v-for="y in dir.years" :key="y.id" :value="y.id">
                {{ y.name }}
              </option>
            </select></label
          >
          <label
            >Semester<select
              required
              v-model="form.semester_id"
              :disabled="!!editing?.assignments_count"
            >
              <option value="">Pilih</option>
              <option
                v-for="s in dir.years.find((y) => y.id === form.year_id)
                  ?.semesters"
                :key="s.id"
                :value="s.id"
              >
                {{ s.name }}
              </option>
            </select></label
          >
          <label
            >Instrumen<select
              required
              v-model="form.version_id"
              :disabled="!!editing?.assignments_count"
            >
              <option value="">Pilih versi terbit</option>
              <option v-for="v in versions" :key="v.id" :value="v.id">
                {{ versionTitle(v) }}
              </option>
            </select></label
          >
          <label v-if="course?.target === 'staff'"
            >Semester ABS<select
              required
              v-model="form.slot"
              :disabled="!!editing?.assignments_count"
            >
              <option :value="null">Pilih</option>
              <option :value="1">1</option>
              <option :value="2">2</option>
            </select></label
          >
          <label
            >Mulai WIB<input
              required
              type="datetime-local"
              v-model="form.starts_at"
          /></label>
          <label
            >Selesai WIB<input
              required
              type="datetime-local"
              v-model="form.ends_at"
          /></label>
          <label><input type="checkbox" v-model="form.active" /> Aktif</label>
          <button class="primary">Simpan periode</button>
          <button type="button" v-if="form.id" @click="edit()">Batal</button>
        </form>
        <table>
          <thead>
            <tr>
              <th>Periode</th>
              <th>Akademik</th>
              <th>Versi</th>
              <th>Jadwal WIB</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in dir.periods" :key="p.id">
              <td>{{ p.name }} · {{ p.active ? "Aktif" : "Nonaktif" }}</td>
              <td>{{ p.year.name }} · {{ p.semester.name }}</td>
              <td>{{ versionTitle(p.version) }} · {{ p.version.status }}</td>
              <td>
                {{ displayWib(p.starts_at) }} – {{ displayWib(p.ends_at) }}
              </td>
              <td>
                <button @click="edit(p)">Edit</button
                ><button v-if="!p.assignments_count" @click="remove(p)">
                  Hapus</button
                ><button
                  v-if="
                    p.active && dir.versions.some((v) => v.id === p.version_id)
                  "
                  @click="prepare(p.id)"
                >
                  Tugaskan
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </template>
      <template v-if="tab === 'new'">
        <h3>Pilih peserta dan penilai</h3>
        <div class="line">
          <label
            >Periode<select v-model="periodId" @change="prepare(periodId)">
              <option value="">Pilih periode aktif</option>
              <option
                v-for="p in dir.periods.filter(
                  (p) =>
                    p.active && dir.versions.some((v) => v.id === p.version_id),
                )"
                :key="p.id"
                :value="p.id"
              >
                {{ p.name }} · {{ p.year.name }} · {{ p.semester.name }} ·
                {{ versionTitle(p.version) }}
              </option>
            </select></label
          >
          <template v-if="chosen?.version.target === 'student'">
            <label
              >Kelas<select v-model="roomId" @change="loadRoster">
                <option value="">Pilih kelas</option>
                <option v-for="r in rooms" :key="r.id" :value="r.id">
                  {{ r.name }}
                </option>
              </select></label
            >
            <label
              >Guru penilai<select v-model="teacher">
                <option value="">Pilih guru</option>
                <option
                  v-for="t in roster.teachers"
                  :key="t.id"
                  :value="t.id"
                  :disabled="!t.ready"
                >
                  {{ t.name }} · {{ t.code
                  }}{{ t.ready ? "" : " (akses belum siap)" }}
                </option>
              </select></label
            >
          </template>
        </div>
        <p v-if="roomId && !busy && !roster.teachers?.some((t) => t.ready)">
          Belum ada guru kelas dengan akun aktif dan izin tugas.
        </p>
        <p
          v-if="
            !busy &&
            (roomId || chosen?.version.target === 'staff') &&
            !roster.participants.length
          "
        >
          Tidak ada peserta yang sesuai.
        </p>
        <template v-if="roster.participants.length">
          <p>
            Penilai membutuhkan akun aktif terhubung dengan izin
            assessment.tasks. Kelola hubungan manager melalui Master Data.
          </p>
          <button
            @click="roster.participants.forEach((p) => (p.checked = valid(p)))"
          >
            Pilih semua yang siap</button
          ><button
            @click="roster.participants.forEach((p) => (p.checked = false))"
          >
            Kosongkan pilihan
          </button>
          <table>
            <thead>
              <tr>
                <th>Peserta</th>
                <template v-if="!roomId"
                  ><th>Self</th>
                  <th>Manager</th></template
                >
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in roster.participants" :key="p.id">
                <td>
                  <label
                    ><input type="checkbox" v-model="p.checked" />
                    {{ p.name }} · {{ p.code }}</label
                  >
                </td>
                <template v-if="p.managers">
                  <td>
                    <label v-if="p.ready"
                      ><input type="checkbox" v-model="p.self" /> Self</label
                    ><span v-else>Akun atau izin belum tersedia</span>
                  </td>
                  <td>
                    <select
                      v-model="p.manager_id"
                      :aria-label="'Manager ' + p.name"
                    >
                      <option value="">Tanpa tugas Manager</option>
                      <option
                        v-for="m in p.managers"
                        :key="m.id"
                        :value="m.id"
                        :disabled="!m.ready"
                      >
                        {{ m.name }} · {{ m.code }}
                      </option>
                    </select>
                    <span v-if="!p.managers.some((m) => m.ready)">
                      Manager belum tersedia atau belum memiliki akses.</span
                    >
                  </td>
                </template>
              </tr>
            </tbody>
          </table>
          <button
            class="primary"
            :disabled="
              !selected.length ||
              selected.some((p) => !valid(p)) ||
              (!!roomId && !teacher)
            "
            @click="assign"
          >
            Tugaskan {{ selected.length }} peserta
          </button>
        </template>
      </template>
      <template v-if="tab === 'list'">
        <form class="line" @submit.prevent="run(() => list())">
          <template v-if="isGuru">
            <label
              >Kelas<select v-model="filters.classroom_id">
                <option value="">Semua</option>
                <option v-for="r in ownFilters.rooms" :key="r.id" :value="r.id">
                  {{ r.name }}
                </option>
              </select></label
            >
            <label
              >Periode<select v-model="filters.period_id">
                <option value="">Semua</option>
                <option
                  v-for="p in ownFilters.periods"
                  :key="p.id"
                  :value="p.id"
                >
                  {{ p.name }}
                </option>
              </select></label
            >
          </template>
          <template v-if="!mine">
            <label
              >Tahun ajaran<select
                v-model="filters.year_id"
                @change="filters.semester_id = ''"
              >
                <option value="">Semua</option>
                <option v-for="y in dir.years" :key="y.id" :value="y.id">
                  {{ y.name }}
                </option>
              </select></label
            >
            <label
              >Semester<select v-model="filters.semester_id">
                <option value="">Semua</option>
                <optgroup
                  v-for="y in dir.years.filter(
                    (y) => !filters.year_id || y.id === filters.year_id,
                  )"
                  :key="y.id"
                  :label="y.name"
                >
                  <option v-for="s in y.semesters" :key="s.id" :value="s.id">
                    {{ s.name }}
                  </option>
                </optgroup>
              </select></label
            >
            <label
              >Periode<select v-model="filters.period_id">
                <option value="">Semua</option>
                <option v-for="p in dir.periods" :key="p.id" :value="p.id">
                  {{ p.name }}
                </option>
              </select></label
            >
            <label
              >Template<select v-model="filters.template_id">
                <option value="">Semua</option>
                <option v-for="[id, name] in templates" :key="id" :value="id">
                  {{ name }}
                </option>
              </select></label
            >
            <label
              >Jenjang<select
                v-model="filters.stage_id"
                @change="filters.classroom_id = ''"
              >
                <option value="">Semua</option>
                <option v-for="[id, name] in stages" :key="id" :value="id">
                  {{ name }}
                </option>
              </select></label
            >
            <label
              >Kelas<select v-model="filters.classroom_id">
                <option value="">Semua</option>
                <option
                  v-for="r in dir.rooms.filter(
                    (r) =>
                      !filters.stage_id ||
                      r.grade.stage.id === filters.stage_id,
                  )"
                  :key="r.id"
                  :value="r.id"
                >
                  {{ r.grade.name }} · {{ r.name }}
                </option>
              </select></label
            >
            <label
              >Penilai<input type="search" v-model="filters.assessor"
            /></label>
          </template>
          <label
            >Jenis asesmen<select v-model="filters.target">
              <option value="">Semua</option>
              <option value="student">Siswa</option>
              <option value="staff">ABS</option>
            </select></label
          >
          <label
            >Jenis penilai<select v-model="filters.kind">
              <option value="">Semua</option>
              <option v-for="(name, key) in taskKinds" :key="key" :value="key">
                {{ name }}
              </option>
            </select></label
          >
          <label
            >Status<select v-model="filters.status">
              <option value="">Semua</option>
              <option v-for="(name, key) in taskStates" :key="key" :value="key">
                {{ name }}
              </option>
            </select></label
          >
          <label
            >Peserta<input type="search" v-model="filters.participant"
          /></label>
          <button class="primary">Cari</button>
          <button
            type="button"
            @click="
              filters = {};
              run(() => list());
            "
          >
            Semua tugas
          </button>
        </form>
        <table>
          <thead>
            <tr>
              <th>Peserta / kelas</th>
              <th>Penilai</th>
              <th>Instrumen</th>
              <th>Periode</th>
              <th>Batas waktu WIB</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="t in page.data" :key="t.id">
              <td>
                {{ t.participant }}<br />{{ t.snapshot.classroom || "SDM" }}
              </td>
              <td>{{ t.assessor }} · {{ taskKinds[t.kind] }}</td>
              <td>{{ t.snapshot.template }} v{{ t.snapshot.version }}</td>
              <td>
                {{ t.period.name }} · {{ t.snapshot.year }} ·
                {{ t.snapshot.semester }}
                {{ t.period.active ? "" : "(nonaktif)" }}
              </td>
              <td>{{ displayWib(t.ends_at) }}</td>
              <td>{{ taskStates[t.status] }}</td>
              <td>
                <button @click="run(() => open(t.id))">Detail</button
                ><button
                  v-if="formAction(t)"
                  class="primary"
                  @click="openTask(t)"
                >
                  {{ formAction(t) }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="line">
          {{ page.total }} tugas · Halaman {{ page.current_page }} dari
          {{ page.last_page }}
          <button
            :disabled="page.current_page === 1"
            @click="run(() => list(page.current_page - 1))"
          >
            Sebelumnya
          </button>
          <button
            :disabled="page.current_page >= page.last_page"
            @click="run(() => list(page.current_page + 1))"
          >
            Berikutnya
          </button>
        </div>
      </template>
      <template v-if="tab === 'detail' && detail">
        <button
          v-if="formAction(detail)"
          class="primary"
          @click="openTask(detail)"
        >
          {{ formAction(detail) }}
        </button>
        <h3>{{ detail.participant }} · {{ taskStates[detail.status] }}</h3>
        <p>
          {{ detail.snapshot.grade }} {{ detail.snapshot.classroom || "SDM" }} ·
          {{ detail.snapshot.year }} · {{ detail.snapshot.semester }}
        </p>
        <p>
          {{ detail.snapshot.template }} v{{ detail.snapshot.version }} ·
          {{ detail.period.name }}
          {{ detail.period.active ? "" : "(nonaktif)" }}
        </p>
        <p>Penilai {{ taskKinds[detail.kind] }} · {{ detail.assessor }}</p>
        <p>
          {{ displayWib(detail.starts_at) }} –
          {{ displayWib(detail.ends_at) }} WIB
        </p>
        <p>
          Dibuat {{ displayWib(detail.created_at) }} WIB
          {{ detail.creator?.name }}
        </p>
        <template v-if="!mine">
          <template v-if="['assigned', 'scheduled'].includes(detail.status)">
            <label
              >Alasan perubahan<input v-model="change.reason" maxlength="500"
            /></label>
            <div class="line">
              <label
                >Mulai WIB<input
                  type="datetime-local"
                  v-model="change.starts_at"
              /></label>
              <label
                >Selesai WIB<input
                  type="datetime-local"
                  v-model="change.ends_at"
              /></label>
              <button
                :disabled="!change.starts_at || !change.ends_at"
                @click="update('schedule')"
              >
                Ubah jadwal
              </button>
            </div>
            <div class="line">
              <label v-if="detail.kind !== 'self'"
                >Penilai<select v-model="change.rater_id">
                  <option value="">Pilih penilai</option>
                  <option
                    v-for="r in raters"
                    :key="r.id"
                    :value="r.id"
                    :disabled="!r.ready"
                  >
                    {{ r.name }} · {{ r.code }}
                  </option>
                </select></label
              >
              <button
                :disabled="detail.kind !== 'self' && !change.rater_id"
                @click="update('reassign')"
              >
                {{
                  detail.kind === "self"
                    ? "Perbarui akun Self"
                    : "Ganti penilai"
                }}
              </button>
              <button @click="update('cancel')">Batalkan tugas</button>
            </div>
          </template>
          <h4>Riwayat perubahan</h4>
          <table>
            <thead>
              <tr>
                <th>Waktu WIB</th>
                <th>Pelaksana</th>
                <th>Perubahan</th>
                <th>Penilai</th>
                <th>Jadwal WIB</th>
                <th>Alasan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="h in detail.histories" :key="h.id">
                <td>{{ displayWib(h.created_at) }}</td>
                <td>{{ h.actor.name }}</td>
                <td>{{ historyLabels[h.action] }}</td>
                <td>{{ h.after.assessor }}</td>
                <td>
                  {{ displayWib(h.after.starts_at) }} –
                  {{ displayWib(h.after.ends_at) }}
                </td>
                <td>{{ h.reason }}</td>
              </tr>
            </tbody>
          </table>
        </template>
      </template>
    </fieldset>
  </section>
</template>
<style scoped>
.assignments {
  padding: 16px;
  overflow: auto;
}
fieldset {
  border: 0;
  padding: 0;
  min-width: 0;
}
.line {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: end;
  margin: 12px 0;
}
button {
  margin: 3px;
  padding: 8px;
  border: 1px solid #ddd;
}
input[type="checkbox"] {
  width: auto;
}
select {
  max-width: 360px;
}
</style>
