export interface Account {
  id: string;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
}
export interface Row {
  id: string | number;
  name: string;
  email?: string;
  active?: boolean;
  roles?: string[];
  permissions?: string[];
}
export const useAccount = () => useState<Account | null>("account", () => null);
export const canAdminister = (user: Account | null) =>
  !!user?.roles.includes("Superadmin") &&
  user.permissions.includes("access.manage");

export const canManage = (user: Account | null, section: string) =>
  !!user?.permissions.includes("master.manage") &&
  (user.roles.includes("Superadmin") ||
    (section !== "schools" && user.roles.includes("Operator")));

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
        method,
        body,
        retry: 0,
      });
    } catch (e: any) {
      if ((e.status === 401 && path !== "login") || e.status === 419) {
        account.value = null;
        if (path !== "me") await navigateTo("/login");
        throw new Error("Sesi berakhir. Silakan masuk kembali.");
      }
      const field = Object.keys(e.data?.errors || {})[0];
      throw new Error(
        path.startsWith("master/") && field
          ? field === "record" || !e.data.errors[field][0].startsWith("The ")
            ? e.data.errors[field][0]
            : "Periksa " +
              (titles[field] || field) +
              ". Pastikan data valid dan tidak ganda."
          : field
            ? "Periksa isian " +
              field +
              ". Pastikan format benar dan data unik."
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
