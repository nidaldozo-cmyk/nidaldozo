window.goalService = {
  listForUser(userId) {
    return window.FitPulseApi.request(`/users/${encodeURIComponent(userId)}/goals`);
  },
  save(id, goal) {
    return window.FitPulseApi.request(
      id ? `/goals/${encodeURIComponent(id)}` : "/goals",
      { method: id ? "PUT" : "POST", data: goal },
    );
  },
  remove(id) {
    return window.FitPulseApi.request(`/goals/${encodeURIComponent(id)}`, { method: "DELETE" });
  },
};
