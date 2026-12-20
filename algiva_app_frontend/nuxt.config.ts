// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  modules: ["@nuxt/icon/module"],
  runtimeConfig: {
    apiBase: "http://backend:8000",
    public: { apiBase: "http://localhost:8009" },
  },
  app: {
    head: {
      htmlAttrs: { lang: "id" },
      title: "Al Giva • Sistem Manajemen Sekolah",
    },
  },
  compatibilityDate: "2025-07-15",
  devtools: { enabled: false },
});
