window.workoutLogService = {
  listForWorkout(workoutId) {
    return window.FitPulseApi.request(`/workouts/${encodeURIComponent(workoutId)}/logs`);
  },
  save(id, log) {
    return window.FitPulseApi.request(
      id ? `/workout-logs/${encodeURIComponent(id)}` : "/workout-logs",
      { method: id ? "PUT" : "POST", data: log },
    );
  },
  remove(id) {
    return window.FitPulseApi.request(`/workout-logs/${encodeURIComponent(id)}`, { method: "DELETE" });
  },
};
