window.externalExerciseService = {
  random() {
    return window.FitPulseApi.request("/external/exercises/random");
  },
  search(search) {
    return window.FitPulseApi.request(`/external/exercises?search=${encodeURIComponent(search)}`);
  },
};
