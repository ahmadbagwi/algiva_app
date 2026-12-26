<script setup lang="ts">
definePageMeta({ middleware: "dashboard" });
const route = useRoute(),
  api = useApi(),
  account = useAccount();
const menus: Record<string, string> = {
  users: "Manajemen User",
  history: "Riwayat dan rekap asesmen",
  roles: "Manajemen Role",
  permissions: "Manajemen Akses",
};
const section = computed(() => String(route.params.section || ""));
const admin = computed(() => canAdminister(account.value));
const masterMenus = computed(() =>
  Object.entries(resources).filter(([key]) => canManage(account.value, key)),
);
const showMaster = ref(true);
const dropdown = ref(false),
  sidebar = ref(false),
  expanded = ref(true),
  error = ref("");
const editor = ref<InstanceType<typeof AccountForm>>();
import AccountForm from "~/components/AccountForm.vue";
async function logout() {
  try {
    await api("logout", "POST");
    clearNuxtData();
    account.value = null;
    await navigateTo("/login");
  } catch (e) {
    error.value = (e as Error).message;
  }
}
</script>
<template>
  <div
    class="shell"
    @click="dropdown = false"
    @keydown.esc="
      dropdown = false;
      sidebar = false;
    "
  >
    <p v-if="error" role="alert">{{ error }}</p>
    <template v-if="account">
      <div v-if="sidebar" class="shade" @click="sidebar = false"></div>
      <aside :class="{ open: sidebar }">
        <Brand />
        <nav @click="sidebar = false">
          <NuxtLink to="/dashboard"
            ><svg
              width="18"
              height="18"
              fill="none"
              stroke="currentColor"
              stroke-width="1.5"
            >
              <rect
                v-for="i in 4"
                :key="i"
                :x="i % 2 ? 1 : 10"
                :y="i < 3 ? 1 : 10"
                width="6"
                height="6"
                rx="1"
              /></svg
            >Dashboard</NuxtLink
          >
          <NuxtLink v-if="hasPsb(account)" to="/dashboard/psb"
            >Pendaftaran siswa</NuxtLink
          >
          <NuxtLink v-if="canBuild(account)" to="/dashboard/assessments"
            >Assessment Builder</NuxtLink
          >
          <NuxtLink v-if="canAssign(account)" to="/dashboard/assignments"
            >Penugasan asesmen</NuxtLink
          >
          <NuxtLink v-if="canHistory(account)" to="/dashboard/history"
            >Riwayat asesmen</NuxtLink
          >
          <NuxtLink v-if="hasTasks(account)" to="/dashboard/tasks"
            >Tugas asesmen saya</NuxtLink
          >
          <template v-if="admin">
            <button
              :aria-expanded="expanded"
              @click.stop="expanded = !expanded"
            >
              <svg
                width="18"
                height="18"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
              >
                <circle cx="9" cy="5" r="3.5" />
                <path d="M2 17a7 6 0 0114 0" /></svg
              >Akun <span>{{ expanded ? "⌃" : "⌄" }}</span>
            </button>
            <div v-show="expanded" class="sub">
              <NuxtLink
                v-for="(label, path) in menus"
                :key="path"
                :to="'/dashboard/' + path"
                >{{ label }}</NuxtLink
              >
            </div>
          </template>
          <template v-if="masterMenus.length">
            <button
              :aria-expanded="showMaster"
              @click.stop="showMaster = !showMaster"
            >
              Master data <span>{{ showMaster ? "⌃" : "⌄" }}</span>
            </button>
            <div v-show="showMaster" class="sub">
              <NuxtLink
                v-for="[key, info] in masterMenus"
                :key="key"
                :to="'/dashboard/' + key"
              >
                {{ info.title }}
              </NuxtLink>
            </div>
          </template>
        </nav>
      </aside>
      <main class="work">
        <header>
          <button class="mobile" aria-label="Menu" @click="sidebar = true">
            ☰
          </button>
          <h2>
            {{
              section === "assignments"
                ? "Penugasan asesmen"
                : section === "tasks"
                  ? "Tugas asesmen saya"
                  : section === "assessments"
                    ? "Assessment Builder"
                    : section === "psb"
                      ? "Pendaftaran siswa baru"
                      : resources[section]?.title ||
                        menus[section] ||
                        "Dashboard"
            }}
          </h2>
          <button
            class="identity"
            :aria-expanded="dropdown"
            @click.stop="dropdown = !dropdown"
          >
            <b>{{ account.name[0]?.toUpperCase() }}</b><strong>{{
              account.name
            }}</strong
            >⌄
          </button>
          <div v-if="dropdown" class="dropdown card">
            <button @click="editor?.open('profile', account)">Profil</button>
            <button @click="editor?.open('password')">Ganti Password</button>
            <button class="danger" @click="logout">Logout</button>
          </div>
        </header>
        <div class="content">
          <section v-if="!section" class="welcome card">
            <small>{{ account.roles.join(" · ") }}</small>
            <h1>Selamat datang, {{ account.name }}</h1>
            <p>Sistem Manajemen Sekolah Al Giva</p>
          </section>
          <AssessmentHistory
            v-else-if="section === 'history' && canHistory(account)"
          />
          <PsbPanel v-else-if="section === 'psb' && hasPsb(account)" />
          <AssessmentBuilder
            v-else-if="section === 'assessments' && canBuild(account)"
          />
          <AssignmentPanel
            v-else-if="section === 'assignments' && canAssign(account)"
            key="assignments"
            :mine="false"
          />
          <AssignmentPanel
            v-else-if="section === 'tasks' && hasTasks(account)"
            key="tasks"
            :mine="true"
          />
          <MasterData
            v-else-if="
              Object.hasOwn(resources, section) && canManage(account, section)
            "
            :key="section"
            :section="section"
          />
          <Management
            v-else-if="admin && Object.hasOwn(menus, section)"
            :key="section"
            :section="section"
          />
          <p v-else role="alert">Halaman tidak tersedia untuk akun Anda.</p>
        </div>
        <AccountForm ref="editor" @saved="refreshNuxtData()" />
      </main>
    </template>
    <p v-else-if="!error">Memuat akun…</p>
  </div>
</template>
