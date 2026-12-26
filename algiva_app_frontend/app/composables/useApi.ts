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
  account_status?: string;
  disable_pending?: boolean;
  roles?: string[];
  permissions?: string[];
}
export const useAccount = () => useState<Account | null>("account", () => null);
export const canAdminister = (user: Account | null) =>
  !!user?.roles.includes("Superadmin") &&
  user.permissions.includes("access.manage");

export const canAssign = (user: Account | null) =>
  !!user?.permissions.includes("assessment.assign") &&
  user.roles.some((r) => ["Superadmin", "Operator"].includes(r));
export const hasTasks = (user: Account | null) =>
  !!user?.permissions.includes("assessment.tasks");
export const canBuild = (user: Account | null) =>
  !!user?.roles.includes("Superadmin") &&
  user.permissions.includes("assessment.manage");
export const canManage = (user: Account | null, section: string) =>
  !!user?.permissions.includes("master.manage") &&
  (user.roles.includes("Superadmin") ||
    (section !== "schools" && user.roles.includes("Operator")));

export function useApi() {
  const account = useAccount();
  return async function api<T = void>(
    path: string,
    method: "GET" | "POST" | "PUT" | "DELETE" = "GET",
    body?: Record<string, unknown> | FormData,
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
      if (path.startsWith("psb/payment/") && e.data?.payment_error) {
        throw new Error(e.data.message + " (" + e.data.payment_error + ")");
      }
      if (path.startsWith("student-assessments/")) {
        if (e.status === 409)
          throw new Error(e.data?.message || "Draf berubah. Muat ulang tugas.");
        if (e.status === 403)
          throw new Error(
            "Akses atau jadwal penilaian tidak mengizinkan tindakan ini.",
          );
        if (e.status === 422)
          throw new Error(
            String(
              Object.values(e.data?.errors || {}).flat()[0] ||
                "Periksa kembali isian.",
            ),
          );
      }
      const field = Object.keys(e.data?.errors || {})[0];
      if (
        field &&
        (path.startsWith("assessments") || path.startsWith("assignments"))
      ) {
        const reason = e.data.errors[field][0];
        throw new Error(
          reason.startsWith("The ")
            ? "Periksa isian " + field + " (" + reason + ")"
            : reason,
        );
      }
      if (field && path.startsWith("psb/")) {
        const reason = e.data.errors[field][0];
        throw new Error(
          reason.startsWith("The ") ? "Periksa isian " + field + "." : reason,
        );
      }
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

export function canHistory(user: Account | null, target?: string) {
  if (!user) return false;
  if (canAssign(user) && user.permissions.includes("assessment.results"))
    return true;
  return (
    hasTasks(user) &&
    user.roles.some(
      (role) =>
        role === "Guru" ||
        (target !== "student" && ["SDM", "Manager"].includes(role)),
    )
  );
}
