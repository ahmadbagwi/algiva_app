<script setup lang="ts">
import type { Group, Instrument } from "~/utils/assessment";
const props = defineProps<{ version: Instrument }>();
const groups = computed(() => {
  const output: { group: Group; depth: number }[] = [];
  const seen = new Set<Group>();
  function visit(parent: string | null, depth: number) {
    for (const group of ordered(props.version.sections)) {
      if (!group.active || (group.parent || null) !== parent || seen.has(group))
        continue;
      seen.add(group);
      output.push({ group, depth });
      if (group.key) visit(group.key, depth + 1);
    }
  }
  visit(null, 0);
  return output;
});
</script>
<template>
  <form @submit.prevent>
    <h3>{{ version.name }} · Pratinjau</h3>
    <p>{{ version.description }}</p>
    <p>* Wajib. Isian simulasi tidak disimpan.</p>
    <section
      v-for="{ group, depth } in groups"
      :key="group.key"
      :style="{ marginLeft: Math.min(depth, 5) * 16 + 'px' }"
    >
      <h4>{{ group.name }}</h4>
      <p>{{ group.description }}</p>
      <fieldset
        v-for="q in ordered(group.indicators).filter((i) => i.active)"
        :key="q.key"
      >
        <legend>{{ q.name }} {{ q.required ? "*" : "" }}</legend>
        <p v-if="q.description">{{ q.description }}</p>
        <textarea
          v-if="q.type === 'textarea'"
          :required="q.required"
          rows="3"
          :aria-label="q.name"
        />
        <template v-else-if="q.type === 'numeric'">
          <label
            >Nilai {{ (q.scale || version.rules.scale)?.min }} –
            {{ (q.scale || version.rules.scale)?.max }}
            <input
              type="number"
              :min="(q.scale || version.rules.scale)?.min"
              :max="(q.scale || version.rules.scale)?.max"
              :step="(q.scale || version.rules.scale)?.step"
              :required="q.required"
          /></label>
        </template>
        <template v-else>
          <label v-for="(option, n) in ordered(q.options)" :key="option.value">
            <input
              type="radio"
              :name="q.key"
              :value="option.value"
              :required="q.required"
            />
            {{ q.type === "star_rating" ? "★".repeat(n + 1) : option.value }} ·
            {{ option.label }}
          </label>
        </template>
      </fieldset>
    </section>
    <button type="submit">Periksa isian simulasi</button>
  </form>
</template>
<style scoped>
label {
  display: inline-flex;
  gap: 6px;
  align-items: center;
  margin: 6px;
}
input[type="radio"] {
  width: auto;
}
fieldset {
  margin: 12px 0;
  border: 1px solid #ddd;
}
</style>
