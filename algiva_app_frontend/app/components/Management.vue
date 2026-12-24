<script setup lang="ts">
import type { Row } from "~/composables/useApi";
import AccountForm from "./AccountForm.vue";
const { section } = defineProps<{ section: string }>();
const api = useApi(),
  account = useAccount();
const editor = ref<InstanceType<typeof AccountForm>>();
const names: Record<string, string> = {
  users: "User",
  roles: "Role",
  permissions: "Akses",
};
const query = ref("");
const { data, status, error, refresh } = useAsyncData(
  section,
  () => api<Row[]>(section),
  { server: false },
);
const rows = computed(() =>
  data.value?.filter((row) =>
    [row.name, row.email, ...(row.roles || [])]
      .join(" ")
      .toLowerCase()
      .includes(query.value.toLowerCase().trim()),
  ),
);
function saved() {
  query.value = "";
  refresh();
}
</script>
<template>
  <section class="card">
    <div class="toolbar">
      <input
        v-model="query"
        type="search"
        :placeholder="'Cari ' + names[section] + '…'"
        aria-label="Cari"
      /><button class="primary" @click="editor?.open(section)">
        ＋ Tambah {{ names[section] }}
      </button>
    </div>
    <p v-if="status === 'pending'">Memuat data…</p>
    <p v-else-if="error" role="alert">
      {{ error.message }} <button @click="refresh()">Coba lagi</button>
    </p>
    <div v-else class="scroll">
      <table>
        <thead>
          <tr>
            <th>{{ section === "permissions" ? "Kode akses" : "Nama" }}</th>
            <template v-if="section === 'users'"
              ><th>Email</th>
              <th>Role</th>
              <th>Status</th></template
            >
            <th v-if="section === 'roles'">Akses modul</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>
              <strong>{{ row.name }}</strong>
            </td>
            <template v-if="section === 'users'"
              ><td>{{ row.email }}</td>
              <td>{{ row.roles?.join(", ") }}</td>
              <td>
                <small :class="{ danger: !row.active }">{{
                  row.active
                    ? "Aktif"
                    : row.account_status === "pending_payment"
                      ? "Menunggu pembayaran"
                      : "Nonaktif"
                }}</small>
              </td></template
            >
            <td v-if="section === 'roles'">
              {{ row.permissions?.join(", ") || "Belum ada akses" }}
            </td>
            <td>
              <button @click="editor?.open(section, row)">Edit</button>
              <button
                v-if="
                  !(
                    (section === 'roles' &&
                      ['Superadmin', 'Operator', 'Guru', 'Orangtua'].includes(
                        row.name,
                      )) ||
                    section === 'users'
                  )
                "
                class="danger"
                @click="editor?.open(section, row, true)"
              >
                Hapus
              </button>
            </td>
          </tr>
          <tr v-if="!rows?.length">
            <td colspan="5">Tidak ada data.</td>
          </tr>
        </tbody>
      </table>
    </div>
    <AccountForm ref="editor" @saved="saved" />
  </section>
</template>
