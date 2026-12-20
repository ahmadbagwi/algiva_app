export interface Account {
  id: number;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
}
export interface Row {
  id: number;
  name: string;
  email?: string;
  active?: boolean;
  roles?: string[];
  permissions?: string[];
}
export const useAccount = () => useState<Account | null>("account", () => null);
export function useApi() {
  const config = useRuntimeConfig();
  const baseURL = import.meta.server ? config.apiBase : config.public.apiBase;
  const account = useAccount();
  return async function api<T = void>(
    path: string,
    method: "GET" | "POST" | "PUT" | "DELETE" = "GET",
    body?: Record<string, unknown>,
  ) {
    const headers: Record<string, string> = { Accept: "application/json" };
    try {
      if (method !== "GET") {
        const csrf = () =>
          document.cookie
            .split("; ")
            .find((c) => c.startsWith("XSRF-TOKEN="))
            ?.slice(11);
        if (!csrf() || path === "login")
          await $fetch("/sanctum/csrf-cookie", {
            baseURL,
            credentials: "include",
          });
        headers["X-XSRF-TOKEN"] = decodeURIComponent(csrf() || "");
      }
      return await $fetch<T>("/api/v1/" + path, {
        baseURL,
        method,
        body,
        headers,
        credentials: "include",
        retry: 0,
      });
    } catch (e: any) {
      if ((e.status === 401 && path !== "login") || e.status === 419) {
        account.value = null;
        await navigateTo("/login");
        throw new Error("Sesi berakhir. Silakan masuk kembali.");
      }
      const field = Object.keys(e.data?.errors || {})[0];
      throw new Error(
        field
          ? "Periksa isian " + field + ". Pastikan format benar dan data unik."
          : e.status === 429
            ? "Terlalu banyak percobaan. Coba lagi nanti."
            : e.status === 403
              ? "Anda tidak memiliki akses."
              : (e.status < 500 && e.data?.message) ||
                "Tidak dapat menghubungi server.",
      );
    }
  };
}
