<script setup lang="ts">
const props = defineProps<{
  fields: any[];
  answers: Record<string, any>;
  docs?: any[];
  readonly?: boolean;
  preview?: boolean;
}>();
const emit = defineEmits(["upload", "remove", "error"]);
async function openFile(doc: any, preview: boolean) {
  try {
    const file = await $fetch<Blob>(
      "/api/psb/documents/" + doc.id + "?preview=" + (preview ? 1 : 0),
      { headers: { "X-Algiva": "dashboard" }, responseType: "blob" },
    );
    const link = document.createElement("a");
    link.href = URL.createObjectURL(file);
    link.rel = "noopener noreferrer";
    if (preview) link.target = "_blank";
    else link.download = doc.original;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
  } catch {
    emit("error", "Berkas tidak tersedia atau akses ditolak.");
  }
}
const files = (key: string) => props.docs?.filter((d) => d.field === key) || [];
function send(event: Event, key: string, id?: string) {
  const input = event.target as HTMLInputElement;
  if (input.files?.[0]) emit("upload", key, input.files[0], id);
  input.value = "";
}
</script>
<template>
  <div
    v-for="f in fields.filter((x) => x.active)"
    :key="f.key"
    class="psb-field"
  >
    <strong>{{ f.label }}{{ f.required ? " *" : "" }}</strong>
    <p v-if="f.description">{{ f.description }}</p>
    <template v-if="['file', 'image'].includes(f.type)">
      <p>
        {{ f.extensions.join(", ") }} · Maks. {{ f.max_kb }} KB per berkas ·
        {{ f.max_files }} berkas
      </p>
      <div v-for="d in files(f.key)" :key="d.id">
        <span>{{ d.original }}</span>
        <button type="button" @click="openFile(d, true)">Pratinjau</button
        ><button type="button" @click="openFile(d, false)">Unduh</button>
        <template v-if="!readonly"
          ><button type="button" class="danger" @click="emit('remove', d.id)">
            Hapus</button
          ><label
            >Ganti berkas<input
              type="file"
              @change="send($event, f.key, d.id)" /></label
        ></template>
      </div>
      <input
        v-if="!readonly && files(f.key).length < f.max_files"
        type="file"
        :disabled="preview"
        :aria-label="f.label"
        :accept="f.extensions.map((e: string) => '.' + e).join(',')"
        @change="send($event, f.key)"
      />
    </template>
    <template v-else-if="readonly"
      ><p>
        {{
          Array.isArray(answers[f.key])
            ? answers[f.key].join(", ")
            : (answers[f.key] ?? "—")
        }}
      </p></template
    >
    <textarea
      v-else-if="f.type === 'textarea'"
      v-model="answers[f.key]"
      :aria-label="f.label"
      :placeholder="f.placeholder"
    />
    <select
      v-else-if="f.type === 'select'"
      v-model="answers[f.key]"
      :aria-label="f.label"
    >
      <option value="">Pilih</option>
      <option v-for="o in f.options" :key="o">{{ o }}</option>
    </select>
    <template v-else-if="['radio', 'checkbox'].includes(f.type)">
      <label class="check" v-for="o in f.options" :key="o"
        ><input
          v-if="f.type === 'checkbox'"
          type="checkbox"
          :value="o"
          v-model="answers[f.key]"
        /><input
          v-else
          type="radio"
          :name="f.key"
          :value="o"
          v-model="answers[f.key]"
        />{{ o }}</label
      >
    </template>
    <input
      v-else
      :type="f.type"
      :aria-label="f.label"
      v-model="answers[f.key]"
      :placeholder="f.placeholder"
    />
  </div>
</template>
