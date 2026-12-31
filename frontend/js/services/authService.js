window.authService = {
  current() {
    return window.FitPulseApi.request("/auth/me");
  },
  login(credentials) {
    return window.FitPulseApi.request("/auth/login", { method: "POST", data: credentials });
  },
  register(user) {
    return window.FitPulseApi.request("/auth/register", { method: "POST", data: user });
  },
};
