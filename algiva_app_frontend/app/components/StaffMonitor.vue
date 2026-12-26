<script setup lang="ts">
import type { Named } from "~/utils/assignments";
const props = defineProps<{ years: Named[] }>();
const year = defineModel<string>("year", { required: true });
const page = defineModel<number>("page", { required: true });
const emit = defineEmits<{ open: [id: string] }>();
const api = useApi();
const columns = ["1_self", "1_manager", "2_self", "2_manager"];
type ComponentStatus = { id: string; status: string };
type Row = Named & {
  code: string;
  complete: boolean;
  components: Record<string, ComponentStatus>;
};
const results = ref<{ data: Row[]; last_page: number }>();
const error = ref("");
if (!year.value && props.years[0]) year.value = props.years[0].id;
watch(
  [year, page],
  async ([id, n], _, onCleanup) => {
    let current = true;
    onCleanup(() => {
      current = false;
    });
    results.value = undefined;
    error.value = "";
    if (!id) return;
    try {
      const response = await api<NonNullable<typeof results.value>>(
        "staff-assessments/monitor?year_id=" + id + "&page=" + n,
      );
      if (current) results.value = response;
    } catch (e) {
      if (current) error.value = (e as Error).message;
    }
  },
  { immediate: true },
);
</script>
<template>
  <h3>Monitoring ABS</h3>
  <label
    >Tahun ajaran<select v-model="year" @change="page = 1">
      <option v-for="y in years" :key="y.id" :value="y.id">{{ y.name }}</option>
    </select></label
  >
  <p v-if="error" role="alert">{{ error }}</p>
  <p v-else-if="!year">Belum ada tahun ajaran.</p>
  <p v-else-if="!results">Memuat…</p>
  <template v-else>
    <p v-if="!results.data.length">Belum ada SDM.</p>
    <table v-else>
      <thead>
        <tr>
          <th>SDM</th>
          <th>S1 Self</th>
          <th>S1 Manager</th>
          <th>S2 Self</th>
          <th>S2 Manager</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in results.data" :key="row.id">
          <td>{{ row.name }} · {{ row.code }}</td>
          <td v-for="key in columns" :key="key">
            <button
              v-if="row.components[key]?.status === 'completed'"
              @click="emit('open', row.components[key]!.id)"
            >
              Final · Lihat hasil
            </button>
            <template v-else>{{
              !row.components[key]
                ? "Belum ditugaskan"
                : row.components[key]?.status === "in_progress"
                  ? "Draf"
                  : "Belum dimulai"
            }}</template>
          </td>
          <td>{{ row.complete ? "Lengkap" : "Penilaian Belum Lengkap" }}</td>
        </tr>
      </tbody>
    </table>
    <div v-if="results.last_page > 1">
      <button :disabled="page === 1" @click="page--">Sebelumnya</button>
      {{ page }} / {{ results.last_page }}
      <button :disabled="page === results.last_page" @click="page++">
        Berikutnya
      </button>
    </div>
  </template>
</template>
