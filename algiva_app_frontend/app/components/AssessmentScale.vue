<script setup lang="ts">
import type { Scale } from "~/utils/assessment";
defineProps<{ scale: Scale }>();
</script>
<template>
  <div class="line">
    <label
      >Minimum<input type="number" step="any" v-model.number="scale.min"
    /></label>
    <label
      >Maksimum<input type="number" step="any" v-model.number="scale.max"
    /></label>
    <label
      >Interval<input type="number" step="any" v-model.number="scale.step"
    /></label>
    <label
      >Presisi desimal<input
        type="number"
        min="0"
        max="4"
        v-model.number="scale.precision"
    /></label>
  </div>
</template>
