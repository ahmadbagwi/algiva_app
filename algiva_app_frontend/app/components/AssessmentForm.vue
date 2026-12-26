<script setup lang="ts">
import type { AnnualScores } from "~/utils/abs";
import type { Instrument, Indicator } from "~/utils/assessment";
import type { TaskRow } from "~/utils/assignments";
type Input = string | number | null;
type RecordView = {
  task: TaskRow;
  version: Instrument;
  answers: Record<string, Input>;
  self_answers: Record<string, Input> | null;
  editable: boolean;
  revision: number;
  saved_at: string | null;
  finalized_at: string | null;
};
const props = defineProps<{ id: string; mine: boolean; staff: boolean }>();
const emit = defineEmits<{ close: [] }>();
const api = useApi(),
  path = (props.staff ? "staff" : "student") + "-assessments/" + props.id;
const annual = ref<AnnualScores>();
const yearlyValues = computed(
  () => new Map(annual.value?.rows.map((row) => [row.id, row.values] as const)),
);
const annualError = ref(false);
async function loadAnnual() {
  annualError.value = false;
  try {
    annual.value = await api<AnnualScores>("history/staff/" + props.id);
  } catch {
    annualError.value = true;
  }
}
const result = ref<RecordView>(),
  busy = ref(false),
  message = ref(""),
  error = ref(""),
  dirty = ref(false);
const groups = computed(() =>
  result.value
    ? assessmentGroups(result.value.version).map(({ group, depth }) => ({
        group,
        depth,
        questions: ordered(group.indicators).filter(
          (i) => i.active,
        ) as (Indicator & { id: string })[],
      }))
    : [],
);
const indicators = computed(() => groups.value.flatMap((g) => g.questions));
const scale = (q: Indicator) =>
  props.staff ? result.value?.version.rules.scale : q.scale;
const mandatory = computed(() =>
  groups.value.flatMap((g) => g.questions.filter((q) => q.required)),
);
const filled = (id: string) =>
  String(result.value?.answers[id] ?? "").trim() !== "";
const count = computed(
  () => mandatory.value.filter((q) => filled(q.id)).length,
);
const missing = ref(false);
function leave() {
  return !dirty.value || confirm("Tinggalkan jawaban yang belum disimpan?");
}
onBeforeRouteLeave(() => !busy.value && leave());
onBeforeRouteUpdate(() => !busy.value && leave());
function close() {
  if (leave()) emit("close");
}
function clear(id: string) {
  if (result.value) {
    result.value.answers[id] = null;
    dirty.value = true;
  }
}
async function request(action?: "draft" | "final") {
  if (busy.value) return;
  if (action === "final") {
    missing.value = true;
    if (
      !confirm(
        "Kirim penilaian final? Jawaban akan dikunci dan tidak dapat diubah.",
      )
    )
      return;
  }
  busy.value = true;
  error.value = message.value = "";
  try {
    result.value = action
      ? await api<RecordView>(path, "PUT", {
          action,
          revision: result.value!.revision,
          answers: result.value!.answers,
        })
      : await api<RecordView>(path + (props.mine ? "" : "/result"));
    if (props.staff && result.value.finalized_at) await loadAnnual();
    dirty.value = missing.value = false;
    message.value =
      action === "draft"
        ? "Draf tersimpan."
        : action === "final"
          ? "Penilaian final tersimpan."
          : "";
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
onMounted(() => request());
</script>
<template>
  <section class="card student">
    <button :disabled="busy" @click="close">Kembali ke daftar</button>
    <h3 v-if="result">
      {{ result.task.participant }} · {{ taskStates[result.task.status] }}
    </h3>
    <p v-if="busy">Memproses…</p>
    <p role="alert" v-if="error">{{ error }}</p>
    <p role="status" v-if="message">{{ message }}</p>
    <template v-if="result">
      <p>
        <template v-if="staff"
          >ABS · {{ taskKinds[result.task.kind] }} · Semester
          {{ result.task.snapshot.slot }} ·
        </template>
        <template v-else
          >{{ result.task.snapshot.grade }} ·
          {{ result.task.snapshot.classroom }} ·
        </template>
        {{ result.task.snapshot.year }} ·
        {{ result.task.snapshot.semester }}
      </p>
      <p>
        {{ result.task.snapshot.template }} v{{
          result.task.snapshot.version
        }}
        · Penilai {{ result.task.assessor }}
      </p>
      <p>
        {{ result.task.snapshot.period }} ·
        {{ displayWib(result.task.starts_at) }} sampai
        {{ displayWib(result.task.ends_at) }} WIB
      </p>
      <p v-if="staff && result.version.rules.scale">
        Skala {{ result.version.rules.scale.min }} –
        {{ result.version.rules.scale.max }} · Langkah
        {{ result.version.rules.scale.step }} · Terisi
        {{ indicators.filter((q) => filled(q.id)).length }} dari
        {{ indicators.length }} indikator
      </p>
      <p v-if="mine && result.task.kind === 'manager' && !result.self_answers">
        Hasil Self semester ini belum tersedia.
      </p>
      <p v-if="annualError" role="alert">
        Rekap tahunan belum dapat dimuat.
        <button @click="loadAnnual">Coba lagi</button>
      </p>
      <p v-if="annual?.calculation">
        Aturan {{ annual.calculation.rule_version }} · Dihitung
        {{ displayWib(annual.calculation.calculated_at) }} WIB
      </p>
      <p v-if="annual && !annual.full_access">
        Hanya nilai dalam cakupan akses Anda yang ditampilkan.
      </p>
      <p v-if="result.saved_at">
        Terakhir disimpan {{ displayWib(result.saved_at) }} WIB
      </p>
      <p v-if="result.finalized_at">
        Final {{ displayWib(result.finalized_at) }} WIB · Hanya baca
      </p>
      <p v-else-if="!result.editable">
        Di luar periode aktif. Jawaban hanya dapat dibaca.
      </p>
      <p>
        <strong
          >Indikator wajib terisi {{ count }} dari
          {{ mandatory.length }}</strong
        >
        {{ dirty ? " · Belum disimpan" : "" }}
      </p>
      <div v-if="result.editable">
        <button :disabled="busy" @click="request('draft')">Simpan Draf</button>
        <button class="primary" :disabled="busy" @click="request('final')">
          Kirim Final
        </button>
      </div>
      <section
        v-for="{ group, depth, questions } in groups"
        :key="group.key"
        :style="{ marginLeft: Math.min(depth, 5) * 14 + 'px' }"
      >
        <h4>{{ group.name }}</h4>
        <p v-if="group.description">{{ group.description }}</p>
        <fieldset
          v-for="q in questions"
          :key="q.id"
          :disabled="busy"
          @input="dirty = true"
        >
          <legend>{{ q.name }} {{ q.required ? "*" : "" }}</legend>
          <div v-if="annual && q.type === 'numeric'">
            <p>
              <span v-for="key in absComponents" :key="key"
                >S{{ key[0] }} {{ taskKinds[key.slice(2)] }}
                {{ yearlyValues.get(q.id)?.[key]?.value ?? "—" }} ·
              </span>
              <strong
                >Skor akhir indikator {{ scoreLabel(annual, q.id) }}</strong
              >
            </p>
          </div>
          <p v-else-if="result.self_answers">
            Self final · {{ result.self_answers[q.id] ?? "Belum diisi" }}
          </p>
          <p v-if="q.description">{{ q.description }}</p>
          <template v-if="!result.editable">
            <p class="answer" v-if="!filled(q.id)">Belum diisi</p>
            <p
              class="answer"
              v-else-if="q.type === 'textarea' || q.type === 'numeric'"
            >
              {{ result.answers[q.id] }}
            </p>
            <template v-else>
              <template v-for="o in ordered(q.options)" :key="o.value">
                <p v-if="result.answers[q.id] === o.value">
                  {{ q.type === "star_rating" ? "★".repeat(o.score) : o.value }}
                  · {{ o.label }}
                </p>
              </template>
            </template>
          </template>
          <template v-else>
            <textarea
              v-if="q.type === 'textarea'"
              :aria-label="q.name"
              rows="4"
              :required="q.required"
              v-model="result.answers[q.id]"
            />
            <label v-else-if="q.type === 'numeric'"
              >Nilai {{ scale(q)?.min }} – {{ scale(q)?.max }}
              <input
                type="number"
                :min="scale(q)?.min"
                :max="scale(q)?.max"
                :step="scale(q)?.step"
                :required="q.required"
                v-model.number="result.answers[q.id]"
            /></label>
            <template v-else>
              <label v-for="o in ordered(q.options)" :key="o.value">
                <input
                  type="radio"
                  :name="q.id"
                  :value="o.value"
                  v-model="result.answers[q.id]"
                  :required="q.required"
                />
                {{ q.type === "star_rating" ? "★".repeat(o.score) : o.value }} ·
                {{ o.label }}
              </label>
              <button v-if="filled(q.id)" @click="clear(q.id)">
                Kosongkan
              </button>
            </template>
            <p role="alert" v-if="missing && q.required && !filled(q.id)">
              Wajib diisi
            </p>
          </template>
        </fieldset>
      </section>
      <div v-if="result.editable">
        <p>{{ count }} dari {{ mandatory.length }} indikator wajib terisi.</p>
        <p role="alert" v-if="error">{{ error }}</p>
        <p v-if="message">{{ message }}</p>
        <button :disabled="busy" @click="request('draft')">Simpan Draf</button>
        <button class="primary" :disabled="busy" @click="request('final')">
          Kirim Final
        </button>
      </div>
    </template>
  </section>
</template>
<style scoped>
.student {
  padding: 18px;
}
fieldset {
  margin: 14px 0;
  padding: 10px;
  min-width: 0;
  border: 1px solid #ddd;
}
label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin: 6px;
}
input[type="radio"] {
  width: auto;
}
button {
  padding: 8px;
  margin: 4px;
  border: 1px solid #ddd;
}
textarea {
  width: 100%;
}
.answer {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
</style>
