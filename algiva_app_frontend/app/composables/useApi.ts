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
export const canAdminister = (user: Account | null) =>
  !!user?.roles.includes("Superadmin") && user.permissions.includes("access.manage");

export function useApi() {
  const account = useAccount();
  return async function api<T = void>(
    path: string,
    method: "GET" | "POST" | "PUT" | "DELETE" = "GET",
    body?: Record<string, unknown>,
  ) {
    try {
      return await $fetch<T>("/api/" + path, {
        headers: { "X-Algiva": "dashboard" },
        method, body, retry: 0,
      });
    } catch (e: any) {
      if ((e.status === 401 && path !== "login") || e.status === 419) {
        account.value = null;
        if (path !== "me") await navigateTo("/login");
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
