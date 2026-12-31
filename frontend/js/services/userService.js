window.userService = {
  list() {
    return window.FitPulseApi.request("/users");
  },
  get(id) {
    return window.FitPulseApi.request(`/users/${encodeURIComponent(id)}`);
  },
  save(id, user) {
    return window.FitPulseApi.request(
      id ? `/users/${encodeURIComponent(id)}` : "/users",
      { method: id ? "PUT" : "POST", data: user },
    );
  },
  update(id, user) {
    return window.FitPulseApi.request(`/users/${encodeURIComponent(id)}`, { method: "PUT", data: user });
  },
  remove(id) {
    return window.FitPulseApi.request(`/users/${encodeURIComponent(id)}`, { method: "DELETE" });
  },
};
