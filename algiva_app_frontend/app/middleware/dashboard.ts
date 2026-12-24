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
  if (to.params.section && !canAdminister(account.value))
    return navigateTo("/dashboard");
});
