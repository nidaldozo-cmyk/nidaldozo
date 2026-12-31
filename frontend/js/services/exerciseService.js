window.exerciseService = {
  list() {
    return window.FitPulseApi.request("/exercises");
  },
};
