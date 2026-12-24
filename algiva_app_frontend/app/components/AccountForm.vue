<script setup lang="ts">
import type { Row, Account } from "~/composables/useApi";
const emit = defineEmits(["saved"]);
const api = useApi(),
  account = useAccount();
const dialog = ref<HTMLDialogElement>(),
  kind = ref(""),
  deleting = ref(false),
  busy = ref(false),
  error = ref(""),
  failed = ref(false);
const form = ref<Row>({ id: 0, name: "" }),
  options = ref<Row[]>([]);
const password = ref(""),
  current = ref(""),
  confirmation = ref("");
const titles: Record<string, string> = {
  users: "User",
  roles: "Role",
  permissions: "Akses",
  profile: "Profil",
  password: "Ganti Password",
};
const selection = computed(() =>
  kind.value === "users" ? "roles" : "permissions",
);
const self = computed(
  () => kind.value === "users" && form.value.id === account.value?.id,
);
async function open(type: string, row?: Row, remove = false) {
  kind.value = type;
  deleting.value = remove;
  form.value = {
    id: row?.id || 0,
    name: row?.name || "",
    email: row?.email || "",
    active: row?.active ?? true,
    account_status: row?.account_status,
    disable_pending: false,
    roles: [...(row?.roles || [])],
    permissions: [...(row?.permissions || [])],
  };
  password.value = current.value = confirmation.value = error.value = "";
  options.value = [];
  failed.value = false;
  dialog.value?.showModal();
  if (!remove && ["users", "roles"].includes(type)) {
    busy.value = true;
    try {
      options.value = await api<Row[]>(selection.value);
    } catch (e) {
      failed.value = true;
      error.value = (e as Error).message;
    } finally {
      busy.value = false;
    }
  }
}
defineExpose({ open });
async function save() {
  busy.value = true;
  error.value = "";
  const row = form.value,
    type = kind.value;
  const path = type + (row.id && type !== "profile" ? "/" + row.id : "");
  const body: Record<string, unknown> = { name: row.name };
  if (type === "users" || type === "profile") body.email = row.email;
  if (type === "users")
    Object.assign(body, {
      roles: row.roles,
      active: row.active,
      disable_pending: row.disable_pending,
      password: password.value || undefined,
    });
  if (type === "roles") body.permissions = row.permissions;
  try {
    if (deleting.value) await api(path, "DELETE");
    else if (type === "password")
      await api(type, "PUT", {
        current_password: current.value,
        password: password.value,
        password_confirmation: confirmation.value,
      });
    else if (type === "profile")
      account.value = await api<Account>(type, "PUT", body);
    else {
      await api(path, row.id ? "PUT" : "POST", body);
      if (self.value || type === "roles")
        account.value = await api<Account>("me");
    }
    dialog.value?.close();
    emit("saved");
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <dialog
    ref="dialog"
    aria-labelledby="editor-title"
    @cancel="busy && $event.preventDefault()"
    @close="password = current = confirmation = ''"
  >
    <form @submit.prevent="save">
      <h2 id="editor-title">
        {{
          deleting
            ? "Hapus"
            : kind === "password"
              ? ""
              : form.id
                ? "Edit"
                : "Tambah"
        }}
        {{ titles[kind] }}
      </h2>
      <p v-if="deleting">
        Hapus <strong>{{ form.name }}</strong> secara permanen?
      </p>
      <template v-else>
        <label v-if="kind !== 'password'"
          >{{
            kind === "permissions"
              ? "Kode akses (contoh assessments.create)"
              : "Nama"
          }}
          <input
            v-model.trim="form.name"
            required
            :readonly="
              kind === 'roles' &&
              !!form.id &&
              ['Superadmin', 'Operator', 'Guru', 'Orangtua'].includes(form.name)
            "
        /></label>
        <label v-if="kind === 'users' || kind === 'profile'"
          >Email<input
            v-model.trim="form.email"
            :readonly="kind === 'profile'"
            type="email"
            required
        /></label>
        <label v-if="kind === 'password'"
          >Password saat ini<input
            v-model="current"
            type="password"
            autocomplete="current-password"
            required
        /></label>
        <label v-if="kind === 'password' || (kind === 'users' && !self)"
          >Password baru {{ form.id ? "(opsional)" : "" }}
          <input
            v-model="password"
            type="password"
            autocomplete="new-password"
            minlength="8"
            maxlength="72"
            placeholder="Minimal 8 karakter"
            :required="!form.id"
        /></label>
        <label v-if="kind === 'password'"
          >Konfirmasi password<input
            v-model="confirmation"
            type="password"
            autocomplete="new-password"
            required
        /></label>
        <label
          v-if="kind === 'users' && form.account_status === 'pending_payment'"
          class="check"
          ><input type="checkbox" v-model="form.disable_pending" />Nonaktifkan
          akun yang menunggu pembayaran</label
        >
        <label v-else-if="kind === 'users'" class="check"
          ><input v-model="form.active" type="checkbox" :disabled="self" />Akun
          aktif</label
        >
        <fieldset v-if="kind === 'users' || kind === 'roles'">
          <legend>{{ kind === "users" ? "Role" : "Akses modul" }}</legend>
          <label v-for="item in options" :key="item.id" class="check"
            ><input
              v-model="form[selection]"
              type="checkbox"
              :value="item.name"
              :disabled="
                (self && item.name === 'Superadmin') ||
                item.name === 'access.manage'
              "
            />{{ item.name }}</label
          >
        </fieldset>
      </template>
      <p role="alert">{{ error }}</p>
      <footer>
        <button type="button" :disabled="busy" @click="dialog?.close()">
          Batal</button
        ><button
          class="primary"
          :class="{ remove: deleting }"
          :disabled="busy || failed"
        >
          {{ busy ? "Memproses…" : deleting ? "Hapus" : "Simpan" }}
        </button>
      </footer>
    </form>
  </dialog>
</template>
