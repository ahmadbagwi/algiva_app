import type { Account } from "~/composables/useApi";

export default defineNuxtRouteMiddleware(async (to) => {
  if (import.meta.server) return;
  const account = useAccount();
  try {
    account.value = await useApi()<Account>("me");
  } catch {
    account.value = null;
    return navigateTo("/login");
  }
  const section = String(to.params.section || "");
  if (
    section &&
    !(section === "history"
      ? canHistory(account.value)
      : section === "assignments"
        ? canAssign(account.value)
        : section === "tasks"
          ? hasTasks(account.value)
          : section === "assessments"
            ? canBuild(account.value)
            : section === "psb"
              ? hasPsb(account.value)
              : Object.hasOwn(resources, section)
                ? canManage(account.value, section)
                : canAdminister(account.value))
  )
    return navigateTo("/dashboard");
});
