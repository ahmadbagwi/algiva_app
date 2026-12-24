<script setup lang="ts">
import type { MasterPage } from "~/utils/master";
import type { Row } from "~/composables/useApi";
const props = defineProps<{
  field: string;
  label?: string;
  disabled?: boolean;
  required?: boolean;
}>();
const model = defineModel<string | null>();
const api = useApi();
const search = ref(""),
  page = ref(1),
  last = ref(1),
  error = ref("");
const choices = ref<{ id: string; label: string }[]>([]);
const selected = ref(props.label);
let serial = 0;
async function load() {
  const current = ++serial;
  error.value = "";
  try {
    if (props.field === "user_id") {
      const users = await api<Row[]>("users");
      if (current !== serial) return;
      choices.value = users
        .map((u) => ({ id: String(u.id), label: u.name + " · " + u.email }))
        .filter((u) =>
          u.label.toLowerCase().includes(search.value.toLowerCase()),
        );
    } else {
      const params = new URLSearchParams({
        page: String(page.value),
        q: search.value,
      });
      if (props.field === "teacher_id") params.set("is_teacher", "1");
      const result = await api<MasterPage>(
        "master/" + references[props.field] + "?" + params,
      );
      if (current !== serial) return;
      choices.value = result.data;
      last.value = result.last_page;
    }
  } catch (e) {
    error.value = (e as Error).message;
  }
}
let timer: ReturnType<typeof setTimeout>;
watch(search, () => {
  clearTimeout(timer);
  timer = setTimeout(() => {
    page.value = 1;
    load();
  }, 300);
});
onMounted(() => {
  if (!props.disabled) load();
});
onUnmounted(() => clearTimeout(timer));
</script>
<template>
  <div class="picker">
    <input
      v-if="!disabled"
      v-model="search"
      type="search"
      :aria-label="'Cari ' + titles[field]"
      :placeholder="'Cari ' + titles[field]"
    />
    <select
      :aria-label="titles[field]"
      :value="model || ''"
      :disabled="disabled"
      :required="required"
      @change="
        (event) => {
          const input = event.target as HTMLSelectElement;
          selected = input.selectedOptions[0]?.text;
          model = input.value || null;
        }
      "
    >
      <option value="">{{ required ? "Pilih" : "Tanpa pilihan" }}</option>
      <option
        v-if="model && !choices.some((c) => c.id === model)"
        :value="model"
      >
        {{ selected }}
      </option>
      <option v-for="choice in choices" :key="choice.id" :value="choice.id">
        {{ choice.label }}
      </option>
    </select>
    <div v-if="last > 1">
      <button
        type="button"
        :disabled="page <= 1"
        @click="
          page--;
          load();
        "
      >
        ‹
      </button>
      {{ page }} / {{ last }}
      <button
        type="button"
        :disabled="page >= last"
        @click="
          page++;
          load();
        "
      >
        ›
      </button>
    </div>
    <span v-if="error" role="alert">{{ error }}</span>
  </div>
</template>
