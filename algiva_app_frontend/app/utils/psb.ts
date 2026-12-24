import type { Account } from "~/composables/useApi";
export const hasPsb = (a: Account | null) =>
  a?.roles.includes("Orangtua") ||
  a?.permissions.some((p) => ["psb.configure", "psb.review"].includes(p));
export const rupiah = (n: number) => "Rp" + Number(n).toLocaleString("id-ID");
export const wib = (v: string) =>
  new Date(v).toLocaleString("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: "Asia/Jakarta",
  }) + " WIB";
export const localDate = (v: string) =>
  new Date(new Date(v).getTime() + 7 * 3600000).toISOString().slice(0, 16);
export const stateName = (key: string) =>
  (
    ({
      unpaid: "Belum dibayar",
      open: "Terbuka",
      fulfilled: "Terpenuhi",
      replaced: "Diganti",
      pending: "Menunggu",
      paid: "Lunas",
      expired: "Kedaluwarsa",
      failed: "Gagal",
      cancelled: "Dibatalkan",
      draft: "Draf",
      submitted: "Dikirim",
      verified: "Terverifikasi",
      rejected: "Ditolak",
      waiting: "Belum diverifikasi",
      undecided: "Belum diputuskan",
      passed: "Lulus",
    }) as Record<string, string>
  )[key] || key;
