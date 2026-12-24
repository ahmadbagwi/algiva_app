// Only this same-origin bridge receives the browser cookie. Laravel receives a bearer token.
export default defineEventHandler(async (event) => {
  setResponseHeader(event, "Cache-Control", "private, no-store");
  const path = getRouterParam(event, "path") || "";
  const uuid = "[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}";
  const route = new RegExp(
    "^(login|logout|forgot-password|reset-password|me|profile|password|users(/" +
      uuid +
      ")?|(roles|permissions)(/[1-9][0-9]*)?|master/[a-z-]+(/" +
      uuid +
      ")?)$",
  );
  if (!route.test(path)) throw createError({ statusCode: 404 });
  if (
    getHeader(event, "x-algiva") !== "dashboard" ||
    (getHeader(event, "sec-fetch-site") &&
      getHeader(event, "sec-fetch-site") !== "same-origin")
  )
    throw createError({ statusCode: 403 });
  const token = getCookie(event, "algiva");
  const method = event.method;
  const cookie = {
    path: "/api",
    httpOnly: true,
    sameSite: "strict" as const,
    secure: !import.meta.dev,
  };
  const response = await $fetch.raw<any>("/api/v1/" + path, {
    baseURL: useRuntimeConfig(event).apiBase,
    method,
    query: method === "GET" ? getQuery(event) : undefined,
    body: ["POST", "PUT"].includes(method) ? await readBody(event) : undefined,
    headers: {
      Accept: "application/json",
      ...(token ? { Authorization: "Bearer " + token } : {}),
    },
    redirect: "error",
    retry: 0,
    ignoreResponseError: true,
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
