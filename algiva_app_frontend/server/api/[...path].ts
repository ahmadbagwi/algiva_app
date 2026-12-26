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
  const psb =
    /^psb\/(filters|catalog|quote|email\/(register|resend|repeat)|confirm|additional|payment\/(snap|status|bill)|setup(\/(periods|templates|offers)(\/[a-f0-9-]{36})?)?|(mine|admin)\/(entries|invoices)|(documents|review|reconcile)\/[a-f0-9-]{36}|entries\/[a-f0-9-]{36}(\/files(\/[a-f0-9-]{36})?)?)$/;
  const assessments = new RegExp(
    "^assessments(/" +
      uuid +
      "(/(save|copy|publish|archive|toggle|discard))?)?$",
  );
  const assignment = new RegExp(
    "^assignments(/(" +
      uuid +
      "|mine(/" +
      uuid +
      ")?|periods(/" +
      uuid +
      "(/candidates)?)?))?$",
  );
  const history = new RegExp(
    "^history/(student|staff)(/(options|" + uuid + "(/" + uuid + ")?))?$",
  );
  const staff = new RegExp(
    "^staff-assessments/(monitor|" + uuid + "(/result)?)$",
  );
  const student = new RegExp(
    "^student-assessments/(filters|" + uuid + "(/result)?)$",
  );
  if (
    !history.test(path) &&
    !staff.test(path) &&
    !student.test(path) &&
    !assignment.test(path) &&
    !route.test(path) &&
    !psb.test(path) &&
    !assessments.test(path)
  )
    throw createError({ statusCode: 404 });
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
  const multipart = path.endsWith("/files") && method === "POST";
  const binary = path.startsWith("psb/documents/");
  if (
    multipart &&
    Number(getHeader(event, "content-length") || 0) > 11 * 1024 * 1024
  )
    throw createError({ statusCode: 413 });
  const response = await $fetch.raw<any>("/api/v1/" + path, {
    baseURL: useRuntimeConfig(event).apiBase,
    method,
    query: method === "GET" ? getQuery(event) : undefined,
    body: ["POST", "PUT"].includes(method)
      ? multipart
        ? await readFormData(event)
        : await readBody(event)
      : undefined,
    headers: {
      Accept: "application/json",
      ...(token ? { Authorization: "Bearer " + token } : {}),
    },
    responseType: binary ? "arrayBuffer" : "json",
    redirect: "error",
    retry: 0,
    ignoreResponseError: true,
  });
  setResponseStatus(event, response.status);
  if (binary) {
    if (!response.ok) throw createError({ statusCode: response.status });
    for (const header of [
      "content-type",
      "content-disposition",
      "x-content-type-options",
      "content-security-policy",
    ]) {
      const value = response.headers.get(header);
      if (value) setResponseHeader(event, header, value);
    }
    return new Uint8Array(response._data);
  }
  if (path === "login" && response.ok) {
    setCookie(event, "algiva", response._data.token, cookie);
    return response._data.user;
  }
  if (path === "logout" || (response.status === 401 && path !== "login"))
    deleteCookie(event, "algiva", cookie);
  if (
    response.status >= 500 &&
    path.startsWith("psb/payment/") &&
    /^([A-Z_]{2,30}|HTTP_[0-9]{3})$/.test(response._data?.payment_error || "")
  ) {
    return {
      payment_error: response._data.payment_error,
      message: response._data.message,
    };
  }
  if (response.status >= 500) return { message: "Gangguan layanan." };
  return response._data;
});
