(function (window) {
  const isNonApachePort = window.location.port !== "" && window.location.port !== "80" && window.location.port !== "443";
  // Deployment setting: replace this local fallback with the public backend URL when hosts differ.
  const API_BASE_URL = isNonApachePort ? "http://localhost/nidaldozo/backend" : "/nidaldozo/backend";
  let errorHandlers = {};

  function apiFetch(endpoint, options) {
    const requestOptions = options || {};
    const {
      method = "GET",
      headers: requestHeaders = {},
      body: requestBody,
      data,
      ...fetchOptions
    } = requestOptions;
    const payload = requestBody === undefined ? data : requestBody;
    const headers = new Headers(requestHeaders);
    headers.set("Accept", "application/json");
    headers.set("Content-Type", "application/json");

    const session = typeof errorHandlers.getSession === "function" ? errorHandlers.getSession() : null;
    if (session) {
      headers.set("Authorization", `Bearer ${session.token}`);
    }

    const controller = new AbortController();
    const request = fetch(`${API_BASE_URL}${endpoint}`, {
      ...fetchOptions,
      method,
      headers,
      body: payload === undefined ? undefined : (typeof payload === "string" ? payload : JSON.stringify(payload)),
      signal: controller.signal,
      credentials: "same-origin",
    }).then(async (response) => {
      const responseText = await response.text();
      let responsePayload = null;

      if (responseText) {
        try {
          responsePayload = JSON.parse(responseText);
        } catch (error) {
          if (response.ok) {
            throw Object.assign(new Error("The API returned an invalid JSON response."), {
              status: response.status,
            });
          }
        }
      }

      if (!response.ok) {
        const error = Object.assign(
          new Error(
            responsePayload && typeof responsePayload.error === "string"
              ? responsePayload.error
              : `Request failed (HTTP ${response.status}).`,
          ),
          { status: response.status, responseJSON: responsePayload },
        );

        if (response.status === 401 && typeof errorHandlers.unauthorized === "function") {
          errorHandlers.unauthorized(error);
        } else if (response.status === 403 && typeof errorHandlers.forbidden === "function") {
          errorHandlers.forbidden(error);
        }

        throw error;
      }

      return responsePayload;
    });

    request.abort = () => controller.abort();
    return request;
  }

  window.FitPulseApi = {
    request: apiFetch,
    setErrorHandlers(handlers) {
      errorHandlers = handlers || {};
    },
  };
})(window);
