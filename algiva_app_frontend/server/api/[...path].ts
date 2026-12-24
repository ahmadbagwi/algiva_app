// Only this same-origin bridge receives the browser cookie. Laravel receives a bearer token.
export default defineEventHandler(async (event) => {
  setResponseHeader(event, "Cache-Control", "private, no-store");
  const path = getRouterParam(event, "path") || "";
  if (!/^(login|logout|forgot-password|reset-password|me|profile|password|(users|roles|permissions)(\/[1-9]\d*)?)$/.test(path))
    throw createError({ statusCode: 404 });
  if (getHeader(event, "x-algiva") !== "dashboard" ||
      (getHeader(event, "sec-fetch-site") && getHeader(event, "sec-fetch-site") !== "same-origin"))
    throw createError({ statusCode: 403 });
  const token = getCookie(event, "algiva");
  const method = event.method;
  const cookie = { path: "/api", httpOnly: true, sameSite: "strict" as const, secure: !import.meta.dev };
  const response = await $fetch.raw<any>("/api/v1/" + path, {
    baseURL: useRuntimeConfig(event).apiBase,
    method,
    body: ["POST", "PUT"].includes(method) ? await readBody(event) : undefined,
    headers: { Accept: "application/json", ...(token ? { Authorization: "Bearer " + token } : {}) },
    redirect: "error", retry: 0, ignoreResponseError: true,
  });
  setResponseStatus(event, response.status);
  if (path === "login" && response.ok) {
    setCookie(event, "algiva", response._data.token, cookie);
    return response._data.user;
  }
  if (path === "logout" || (response.status === 401 && path !== "login"))
    deleteCookie(event, "algiva", cookie);
  if (response.status >= 500) return { message: "Gangguan layanan." };
  return response._data;
});
