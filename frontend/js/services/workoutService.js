window.workoutService = {
  listForUser(userId) {
    return window.FitPulseApi.request(`/users/${encodeURIComponent(userId)}/workouts`);
  },
  save(id, workout) {
    return window.FitPulseApi.request(
      id ? `/workouts/${encodeURIComponent(id)}` : "/workouts",
      { method: id ? "PUT" : "POST", data: workout },
    );
  },
  remove(id) {
    return window.FitPulseApi.request(`/workouts/${encodeURIComponent(id)}`, { method: "DELETE" });
  },
};
