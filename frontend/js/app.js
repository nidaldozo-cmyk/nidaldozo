$(function () {
  const tokenStorageKey = "fitpulse.jwt";
  const userStorageKey = "fitpulse.user";
  const profileAvatarStorageKey = "fitpulse.profile.avatar";
  const maxProfileAvatarSize = 1024 * 1024;
  const routes = new Set([
    "home",
    "login",
    "register",
    "dashboard",
    "workouts",
    "exercises",
    "goals",
    "profile",
    "users",
  ]);
  let currentRoute = "home";
  let externalExerciseSearchRequest = null;
  let routeRequestId = 0;
  let validatedToken = null;
  let pageWorkouts = [];
  let pageLogs = [];
  let pageExercises = [];
  let pageGoals = [];
  let pageUsers = [];

  function getSession() {
    try {
      const token = window.localStorage.getItem(tokenStorageKey);
      const user = JSON.parse(window.localStorage.getItem(userStorageKey) || "null");
      if (!token || !user || !user.id || !user.name || !user.email || !user.role) {
        return null;
      }

      return { token, user };
    } catch (error) {
      console.error("Unable to read the saved session.", error);
      return null;
    }
  }

  function saveSession(token, user) {
    if (
      typeof token !== "string" ||
      !user ||
      !user.id ||
      typeof user.name !== "string" ||
      typeof user.email !== "string" ||
      typeof user.role !== "string"
    ) {
      throw new Error("The authentication response did not include a valid token and user.");
    }

    const safeUser = {
      id: user.id,
      name: user.name,
      email: user.email,
      role: user.role,
    };
    window.localStorage.setItem(tokenStorageKey, token);
    window.localStorage.setItem(userStorageKey, JSON.stringify(safeUser));
    updateNavigation();
    return safeUser;
  }

  function clearSession() {
    window.localStorage.removeItem(tokenStorageKey);
    window.localStorage.removeItem(userStorageKey);
    validatedToken = null;
    updateNavigation();
  }

  function getErrorMessage(xhr, fallback) {
    const payload = xhr && xhr.responseJSON;
    if (payload && typeof payload.error === "string" && payload.error.trim()) {
      return payload.error;
    }
    if (xhr && xhr.message) {
      return xhr.message;
    }
    return fallback || `Request failed${xhr && xhr.status ? ` (HTTP ${xhr.status})` : ""}.`;
  }

  async function ensureValidSession(session) {
    if (validatedToken === session.token) {
      return true;
    }

    const payload = await authService.current();
    if (!payload || String(payload.sub) !== String(session.user.id)) {
      clearSession();
      window.location.hash = "login";
      return false;
    }

    validatedToken = session.token;
    return true;
  }

  function showAlert(selector, message, type) {
    $(selector)
      .removeClass("d-none alert-danger alert-success alert-warning")
      .addClass(`alert-${type || "danger"}`)
      .text(message);
  }

  function hideAlert(selector) {
    $(selector).addClass("d-none").text("");
  }

  function getFieldLabel(form, field) {
    const label = Array.from(form.querySelectorAll("label[for]"))
      .find((item) => item.htmlFor === field.id);
    return label ? label.textContent.trim() : field.name.replace(/_/g, " ");
  }

  function getFieldValidationMessage(form, field) {
    if (!field.willValidate) return "";
    const validity = field.validity;
    const label = getFieldLabel(form, field);

    if (validity.valueMissing) return `${label} is required.`;
    if (validity.typeMismatch && field.type === "email") return "Enter a valid email address.";
    if (validity.tooShort) return `Enter at least ${field.minLength} characters.`;
    if (validity.tooLong) return `Use no more than ${field.maxLength} characters.`;
    if (validity.rangeUnderflow) return `Enter a value of at least ${field.min}.`;
    if (validity.rangeOverflow) return `Enter a value no greater than ${field.max}.`;
    if (validity.stepMismatch) return "Enter a value using the allowed increment.";
    if (validity.badInput) return `Enter a valid ${label.toLowerCase()}.`;
    if (validity.patternMismatch) return `Enter a valid ${label.toLowerCase()}.`;
    if (
      field.required &&
      ["text", "search"].includes(field.type) &&
      field.value.trim() === ""
    ) {
      return `${label} is required.`;
    }

    return "";
  }

  function clearValidationFeedback(form) {
    const $form = $(form);
    $form.find(".invalid-feedback[data-validation-generated='true']").each(function () {
      const feedbackId = this.id;
      $form.find("[aria-describedby]").each(function () {
        const descriptions = String($(this).attr("aria-describedby") || "")
          .split(/\s+/)
          .filter((description) => description !== feedbackId);
        if (descriptions.length) {
          $(this).attr("aria-describedby", descriptions.join(" "));
        } else {
          $(this).removeAttr("aria-describedby");
        }
      });
    });
    $form.find(".invalid-feedback[data-validation-generated='true']").remove();
    $form.find(".is-invalid").removeClass("is-invalid").removeAttr("aria-invalid");
  }

  function markFieldInvalid(field, message) {
    const feedbackId = `${field.id || field.name}-validation-feedback`;
    const $field = $(field);
    $field.siblings(`#${feedbackId}`).remove();
    const $feedback = $("<div>", {
      id: feedbackId,
      class: "invalid-feedback d-block",
      "data-validation-generated": "true",
    }).text(message);
    const descriptions = String($field.attr("aria-describedby") || "")
      .split(/\s+/)
      .filter(Boolean);
    if (!descriptions.includes(feedbackId)) descriptions.push(feedbackId);
    $field
      .addClass("is-invalid")
      .attr("aria-invalid", "true")
      .attr("aria-describedby", descriptions.join(" "));
    $feedback.insertAfter($field);
  }

  function validateForm(form, alertSelector, additionalErrors) {
    clearValidationFeedback(form);
    hideAlert(alertSelector);
    let isValid = true;
    const fields = Array.from(form.querySelectorAll("input, select, textarea"));

    fields.forEach((field) => {
      const message = getFieldValidationMessage(form, field);
      if (message) {
        markFieldInvalid(field, message);
        isValid = false;
      }
    });

    (additionalErrors || []).forEach((error) => {
      const field = form.querySelector(error.selector);
      if (field) {
        markFieldInvalid(field, error.message);
        isValid = false;
      }
    });

    if (!isValid) {
      showAlert(alertSelector, "Please correct the highlighted fields before submitting.");
    }
    return isValid;
  }

  function showGlobalAlert(message) {
    showAlert("#global-alert", message, "danger");
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  window.FitPulseApi.setErrorHandlers({
    getSession,
    unauthorized() {
      clearSession();
      if (currentRoute !== "login" && currentRoute !== "register") {
        window.location.hash = "login";
      }
    },
    forbidden(error) {
      showGlobalAlert(getErrorMessage(error, "Forbidden: you do not have permission to perform this action."));
    },
  });

  function updateNavigation() {
    const session = getSession();
    const authenticated = Boolean(session);
    $(".fitpulse-primary-nav .nav-item").not("#users-nav-item").toggleClass("d-none", !authenticated);
    $(".fitpulse-login-link, .fitpulse-register-link").closest(".nav-item").toggleClass("d-none", authenticated);
    $("#logout-nav-item").toggleClass("d-none", !authenticated);
    $("#users-nav-item").toggleClass("d-none", !authenticated || session.user.role !== "admin");
  }

  function setProfileAvatar(imageData) {
    const $avatar = $(".fitpulse-profile-avatar");
    if (!$avatar.length) return;
    $avatar.find("img").remove();
    $avatar.find(".fitpulse-profile-avatar-initials").toggle(!imageData);
    if (imageData) {
      $("<img>", { src: imageData, alt: "Profile picture" }).appendTo($avatar);
      $("#profile-avatar-remove").removeClass("d-none");
    } else {
      $("#profile-avatar-remove").addClass("d-none");
    }
  }

  function restoreProfileAvatar() {
    try {
      setProfileAvatar(window.localStorage.getItem(profileAvatarStorageKey));
    } catch (error) {
      $("#profile-avatar-status").text("Unable to load the saved profile picture in this browser.");
      console.error("Unable to load the saved profile picture.", error);
    }
  }

  function saveProfileAvatar(file) {
    const $status = $("#profile-avatar-status");
    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
      $status.text("Choose a JPG, PNG, or WebP image.");
      return;
    }
    if (file.size > maxProfileAvatarSize) {
      $status.text("Choose an image smaller than 1 MB.");
      return;
    }
    const reader = new FileReader();
    reader.addEventListener("load", () => {
      if (typeof reader.result !== "string") {
        $status.text("Unable to read that image. Please try another file.");
        return;
      }
      try {
        window.localStorage.setItem(profileAvatarStorageKey, reader.result);
        setProfileAvatar(reader.result);
        $status.text("Profile picture updated.");
      } catch (error) {
        $status.text("Unable to save the profile picture in this browser.");
        console.error("Unable to save the profile picture.", error);
      }
    });
    reader.addEventListener("error", () => {
      $status.text("Unable to read the selected profile picture.");
      console.error("Unable to read the selected profile picture.", reader.error);
    });
    reader.readAsDataURL(file);
  }

  function makeCell(value) {
    return $("<td>").text(value === null || value === undefined || value === "" ? "-" : String(value));
  }

  function makeActionButton(action, id, label, style) {
    return $("<button>", {
      type: "button",
      class: `btn btn-sm ${style || "btn-outline-secondary"} me-1`,
      "data-action": action,
      "data-id": id,
      text: label,
    });
  }

  function makeEmptyRow($tbody, columns, message) {
    $tbody.empty().append(
      $("<tr>").append($("<td>", { colspan: columns, class: "text-body-secondary" }).text(message)),
    );
  }

  function toDate(value) {
    if (!value) {
      return "-";
    }
    const date = new Date(`${value}T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString();
  }

  function getTodayDate() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, "0");
    const day = String(now.getDate()).padStart(2, "0");
    return `${now.getFullYear()}-${month}-${day}`;
  }

  function numberValue(value) {
    const number = Number(value);
    return Number.isFinite(number) ? number : 0;
  }

  async function getOwnedWorkouts() {
    const user = getSession().user;
    const data = await workoutService.listForUser(user.id);
    if (!Array.isArray(data)) {
      throw new Error("The workout endpoint returned an invalid response.");
    }
    return data;
  }

  async function getOwnedGoals() {
    const user = getSession().user;
    const data = await goalService.listForUser(user.id);
    if (!Array.isArray(data)) {
      throw new Error("The goals endpoint returned an invalid response.");
    }
    return data;
  }

  async function getLogsForWorkouts(workouts) {
    if (!workouts.length) {
      return [];
    }
    const logGroups = await Promise.all(
      workouts.map((workout) => workoutLogService.listForWorkout(workout.id)),
    );
    return logGroups.flatMap((logs) => (Array.isArray(logs) ? logs : []));
  }

  async function getExercises() {
    const data = await exerciseService.list();
    if (!Array.isArray(data)) {
      throw new Error("The exercises endpoint returned an invalid response.");
    }
    return data;
  }

  function fillExerciseOptions($select, exercises, selectedId, allowEmpty) {
    $select.empty();
    if (allowEmpty) {
      $select.append($("<option>", { value: "" }).text("No exercise"));
    } else {
      $select.append($("<option>", { value: "" }).text("Choose an exercise"));
    }
    exercises.forEach((exercise) => {
      const $option = $("<option>", { value: exercise.id }).text(exercise.name);
      if (String(exercise.id) === String(selectedId)) {
        $option.prop("selected", true);
      }
      $select.append($option);
    });
  }

  function fillWorkoutOptions($select, workouts, selectedId) {
    $select.empty().append($("<option>", { value: "" }).text("Choose a workout"));
    workouts.forEach((workout) => {
      const $option = $("<option>", { value: workout.id }).text(`${workout.title} (${toDate(workout.workout_date)})`);
      if (String(workout.id) === String(selectedId)) {
        $option.prop("selected", true);
      }
      $select.append($option);
    });
  }

  async function renderDashboard() {
    const user = getSession().user;
    $("#dashboard-welcome").text(`Welcome, ${user.name}`);
    const [workouts, goals, exercises] = await Promise.all([getOwnedWorkouts(), getOwnedGoals(), getExercises()]);
    const logs = await getLogsForWorkouts(workouts);
    $("#dashboard-workout-count").text(workouts.length);
    $("#dashboard-log-count").text(logs.reduce((sum, log) => sum + numberValue(log.sets), 0));
    $("#dashboard-goal-count").text(goals.length);

    const $workouts = $("#dashboard-workouts").empty();
    workouts
      .slice()
      .sort((a, b) => String(b.workout_date).localeCompare(String(a.workout_date)))
      .slice(0, 5)
      .forEach((workout) => {
        $workouts.append($("<tr>").append(makeCell(toDate(workout.workout_date)), makeCell(workout.title)));
      });
    if (!$workouts.children().length) {
      makeEmptyRow($workouts, 2, "No workouts have been recorded yet.");
    }

    const workoutNames = new Map(workouts.map((workout) => [String(workout.id), workout.title]));
    const exerciseNames = new Map(exercises.map((exercise) => [String(exercise.id), exercise.name]));
    const $logs = $("#dashboard-logs").empty();
    logs.slice(0, 5).forEach((log) => {
      $logs.append(
        $("<tr>").append(
          makeCell(workoutNames.get(String(log.workout_id))),
          makeCell(exerciseNames.get(String(log.exercise_id)) || `Exercise #${log.exercise_id}`),
          makeCell(log.sets),
          makeCell(log.reps),
          makeCell(log.weight),
        ),
      );
    });
    if (!$logs.children().length) {
      makeEmptyRow($logs, 5, "No training logs have been recorded yet.");
    }

    const $goals = $("#dashboard-goals").empty();
    goals.forEach((goal) => {
      const target = numberValue(goal.target_value);
      const current = numberValue(goal.current_value);
      const progress = target > 0 ? Math.min(100, Math.round((current / target) * 100)) : 0;
      const $item = $("<div>");
      $("<div>", { class: "d-flex justify-content-between mb-2" })
        .append($("<strong>").text(goal.goal_type), $("<span>").text(`${current} / ${target}`))
        .appendTo($item);
      const $bar = $("<div>", {
        class: "progress-bar",
        role: "progressbar",
        "aria-valuenow": progress,
        "aria-valuemin": 0,
        "aria-valuemax": 100,
      }).css("width", `${progress}%`).text(`${progress}%`);
      $("<div>", { class: "progress", "aria-label": `${goal.goal_type} progress` }).append($bar).appendTo($item);
      $goals.append($item);
    });
    if (!$goals.children().length) {
      $goals.append($("<p>", { class: "text-body-secondary mb-0" }).text("No goals have been set yet."));
    }
  }

  function renderWorkouts() {
    const $tbody = $("#workouts-table").empty();
    pageWorkouts
      .slice()
      .sort((a, b) => String(b.workout_date).localeCompare(String(a.workout_date)))
      .forEach((workout) => {
        const $actions = $("<td>");
        $actions.append(makeActionButton("edit-workout", workout.id, "Edit"));
        $actions.append(makeActionButton("delete-workout", workout.id, "Delete", "btn-outline-danger"));
        $tbody.append($("<tr>").append(makeCell(toDate(workout.workout_date)), makeCell(workout.title), makeCell(workout.notes), $actions));
      });
    if (!$tbody.children().length) {
      makeEmptyRow($tbody, 4, "No workouts yet. Create one above.");
    }
    fillWorkoutOptions($("#log-workout"), pageWorkouts);
  }

  function renderLogs() {
    const exerciseNames = new Map(pageExercises.map((exercise) => [String(exercise.id), exercise.name]));
    const workoutNames = new Map(pageWorkouts.map((workout) => [String(workout.id), workout.title]));
    const $tbody = $("#logs-table").empty();
    pageLogs.forEach((log) => {
      const $actions = $("<td>");
      $actions.append(makeActionButton("edit-log", log.id, "Edit"));
      $actions.append(makeActionButton("delete-log", log.id, "Delete", "btn-outline-danger"));
      $tbody.append(
        $("<tr>").append(
          makeCell(workoutNames.get(String(log.workout_id))),
          makeCell(exerciseNames.get(String(log.exercise_id)) || `Exercise #${log.exercise_id}`),
          makeCell(log.sets),
          makeCell(log.reps),
          makeCell(log.weight),
          $actions,
        ),
      );
    });
    if (!$tbody.children().length) {
      makeEmptyRow($tbody, 6, "No workout logs yet.");
    }
  }

  async function loadWorkoutsPage() {
    const [workouts, exercises] = await Promise.all([getOwnedWorkouts(), getExercises()]);
    pageWorkouts = workouts;
    pageExercises = exercises;
    fillExerciseOptions($("#log-exercise"), exercises);
    pageLogs = await getLogsForWorkouts(workouts);
    renderWorkouts();
    renderLogs();
  }

  function resetWorkoutForm() {
    const form = $("#workout-form")[0];
    if (!form) return;
    form.reset();
    clearValidationFeedback(form);
    hideAlert("#workouts-alert");
    $(form).find("[name='id']").val("");
    $("#workout-form-title").text("Create workout");
    $("#workout-submit").text("Create");
    $("#workout-cancel").addClass("d-none");
  }

  function resetLogForm() {
    const form = $("#log-form")[0];
    if (!form) return;
    form.reset();
    clearValidationFeedback(form);
    hideAlert("#workouts-alert");
    $(form).find("[name='id']").val("");
    $("#log-form-title").text("Add workout log");
    $("#log-submit").text("Add log");
    $("#log-cancel").addClass("d-none");
    fillWorkoutOptions($("#log-workout"), pageWorkouts);
  }

  function getSafeExternalImageUrl(image) {
    if (typeof image !== "string" || image.trim() === "") return null;
    const imageUrl = document.createElement("a");
    imageUrl.href = image.trim();
    return imageUrl.protocol === "http:" || imageUrl.protocol === "https:" ? imageUrl.href : null;
  }

  function renderExternalExerciseCard(exercise) {
    const imageUrl = getSafeExternalImageUrl(exercise.image);
    const $card = $("<article>", { class: "card h-100 fitpulse-exercise-card" });
    const $imageContainer = $("<div>", { class: "ratio ratio-16x9" });
    if (imageUrl) {
      const $image = $("<img>", { class: "card-img-top", alt: `${exercise.name} exercise`, loading: "lazy" }).attr("src", imageUrl);
      $image.on("error", function () {
        $(this).replaceWith($("<div>", { class: "d-flex align-items-center justify-content-center bg-body-tertiary", role: "img", "aria-label": "Image unavailable" }).text("Image unavailable"));
      });
      $imageContainer.append($image);
    } else {
      $imageContainer.append($("<div>", { class: "d-flex align-items-center justify-content-center bg-body-tertiary", role: "img", "aria-label": "Image unavailable" }).text("Image unavailable"));
    }
    const $body = $("<div>", { class: "card-body" });
    $("<h3>", { class: "h5 card-title" }).text(exercise.name || "Unknown exercise").appendTo($body);
    $("<span>", { class: "badge text-bg-secondary me-2" }).text(exercise.muscle_group || "Not specified").appendTo($body);
    $("<span>", { class: "badge text-bg-light border" }).text(exercise.equipment || "Not specified").appendTo($body);
    return $("<div>", { class: "col-12 col-sm-6 col-lg-4" }).append($card.append($imageContainer, $body));
  }

  async function loadRandomExternalExercises() {
    const $results = $("#external-exercise-results");
    if (externalExerciseSearchRequest) externalExerciseSearchRequest.abort();
    $results.empty().attr("aria-busy", "true");
    $("<p>", { class: "col-12", role: "status" }).text("Loading random exercises...").appendTo($results);

    const request = externalExerciseService.random();
    externalExerciseSearchRequest = request;
    try {
      const exercises = await request;
      if (externalExerciseSearchRequest !== request) return;
      if (!Array.isArray(exercises)) {
        throw new Error("The random exercise endpoint returned an invalid response.");
      }

      $results.empty().attr("aria-busy", "false");
      if (exercises.length === 0) {
        $results.append($("<p>", { class: "col-12 text-body-secondary" }).text("No exercises are available right now."));
        return;
      }

      exercises.forEach((exercise) => $results.append(renderExternalExerciseCard(exercise)));
    } catch (error) {
      if (externalExerciseSearchRequest !== request || error.name === "AbortError") return;
      $results.empty().attr("aria-busy", "false");
      throw error;
    } finally {
      if (externalExerciseSearchRequest === request) {
        externalExerciseSearchRequest = null;
      }
    }
  }

  async function renderGoals() {
    const [goals, exercises] = await Promise.all([getOwnedGoals(), getExercises()]);
    pageGoals = goals;
    pageExercises = exercises;
    $("#goal-deadline").attr("min", getTodayDate());
    fillExerciseOptions($("#goal-exercise"), exercises, null, true);
    const exerciseNames = new Map(exercises.map((exercise) => [String(exercise.id), exercise.name]));
    const $tbody = $("#goals-table").empty();
    goals.forEach((goal) => {
      const $actions = $("<td>");
      $actions.append(makeActionButton("edit-goal", goal.id, "Edit"));
      $actions.append(makeActionButton("delete-goal", goal.id, "Delete", "btn-outline-danger"));
      $tbody.append(
        $("<tr>").append(
          makeCell(goal.goal_type),
          makeCell(`${goal.target_value}${goal.exercise_id ? ` (${exerciseNames.get(String(goal.exercise_id)) || "exercise"})` : ""}`),
          makeCell(goal.current_value),
          makeCell(toDate(goal.deadline)),
          $actions,
        ),
      );
    });
    if (!$tbody.children().length) {
      makeEmptyRow($tbody, 5, "No goals yet. Create one above.");
    }
  }

  async function renderUsers() {
    pageUsers = await userService.list();
    const $tbody = $("#users-table").empty();
    pageUsers.forEach((user) => {
      const $actions = $("<td>");
      $actions.append(makeActionButton("edit-user", user.id, "Edit"));
      $actions.append(makeActionButton("delete-user", user.id, "Delete", "btn-outline-danger"));
      $tbody.append($("<tr>").append(makeCell(user.name), makeCell(user.email), makeCell(user.role), $actions));
    });
    if (!$tbody.children().length) {
      makeEmptyRow($tbody, 4, "No users found.");
    }
  }

  async function initRoute(route) {
    try {
      if (route === "dashboard") {
        await renderDashboard();
      } else if (route === "workouts") {
        await loadWorkoutsPage();
      } else if (route === "exercises") {
        await loadRandomExternalExercises();
      } else if (route === "goals") {
        await renderGoals();
      } else if (route === "profile") {
        await loadProfile();
      } else if (route === "users") {
        await renderUsers();
      }
    } catch (xhr) {
      const selector = `#${route}-alert`;
      showAlert(selector, getErrorMessage(xhr, `Unable to load ${route} data.`));
    }
  }

  async function loadProfile() {
    const session = getSession();
    const user = await userService.get(session.user.id);
    $("#profile-title").text(user.name);
    $("#profile-role").text(user.role);
    $("#profile-name").val(user.name);
    $("#profile-email").val(user.email);
    $("#profile-password").val("");
    $(".fitpulse-profile-avatar-initials").text(
      user.name.split(/\s+/).map((part) => part.charAt(0)).join("").slice(0, 2).toUpperCase(),
    );
    restoreProfileAvatar();
  }

  function renderRoute() {
    const routeFromHash = window.location.hash.slice(1) || "home";
    let route = routes.has(routeFromHash) ? routeFromHash : "home";
    const session = getSession();

    if (!session && !["home", "login", "register"].includes(route)) {
      window.location.hash = "login";
      route = "login";
    }
    if (route === "users" && session && session.user.role !== "admin") {
      window.location.hash = "dashboard";
      route = "dashboard";
      showGlobalAlert("Forbidden: user management is available to administrators only.");
    }

    currentRoute = route;
    updateNavigation();
    const isAuthPage = route === "login" || route === "register";
    $("body").toggleClass("auth-background", isAuthPage);
    $("body").toggleClass("home-page", route === "home");
    $("body").toggleClass("app-background", !isAuthPage);
    const $routeLinks = $(".navbar a[href^='#']");
    $routeLinks.each(function () {
      const isActive = this.hash === `#${route}`;
      $(this).toggleClass("active", isActive);
      if (isActive) $(this).attr("aria-current", "page");
      else $(this).removeAttr("aria-current");
    });

    const thisRequest = ++routeRequestId;
    const view = route === "home" ? "fitpulse" : route;
    viewService.load(view)
      .done((response) => {
        if (thisRequest !== routeRequestId) return;
        const parsedView = new DOMParser().parseFromString(response, "text/html");
        $(parsedView.body).find("script").remove();
        $("#app-content").empty().append(Array.from(parsedView.body.childNodes));
        $("#home-auth-actions").toggleClass("d-none", Boolean(getSession()));
        if (session && !["home", "login", "register"].includes(route)) {
          ensureValidSession(session)
            .then((isValid) => {
              if (isValid && thisRequest === routeRequestId && route === currentRoute) {
                initRoute(route);
              }
            })
            .catch((error) => {
              if (thisRequest === routeRequestId && route === currentRoute) {
                showAlert(`#${route}-alert`, getErrorMessage(error, `Unable to validate your session.`));
              }
            });
        }
      })
      .fail(() => {
        if (thisRequest !== routeRequestId) return;
        $("#app-content").empty().append(
          $("<div>", { class: "alert alert-danger m-3", role: "alert" }).text(`Unable to load the ${route} page. Please try again.`),
        );
      });
  }

  function resetEntityForm(formSelector, titleSelector, submitSelector, cancelSelector, title, buttonText) {
    const form = $(formSelector)[0];
    if (!form) return;
    form.reset();
    clearValidationFeedback(form);
    hideAlert(form.id === "goal-form" ? "#goals-alert" : "#users-alert");
    $(form).find("[name='id']").val("");
    $(titleSelector).text(title);
    $(submitSelector).text(buttonText);
    $(cancelSelector).addClass("d-none");
  }

  function findById(items, id) {
    return items.find((item) => String(item.id) === String(id));
  }

  $(document).on("click", "#logout-button", function () {
    clearSession();
    window.location.hash = "login";
  });

  $(document).on("change", "#profile-avatar-input", function () {
    const file = this.files && this.files[0];
    if (file) saveProfileAvatar(file);
  });

  $(document).on("click", "#profile-avatar-remove", function () {
    try {
      window.localStorage.removeItem(profileAvatarStorageKey);
      setProfileAvatar(null);
      $("#profile-avatar-status").text("Profile picture removed.");
    } catch (error) {
      $("#profile-avatar-status").text("Unable to remove the saved profile picture in this browser.");
      console.error("Unable to remove the saved profile picture.", error);
    }
  });

  $(document).on("submit", "#login-form", async function (event) {
    event.preventDefault();
    if (!validateForm(this, "#login-alert")) return;
    const form = this;
    const $button = $(form).find("[type='submit']").prop("disabled", true);
    try {
      const result = await authService.login({
        email: $("#login-email").val().trim(),
        password: $("#login-password").val(),
      });
      saveSession(result.token, result.user);
      window.location.hash = "dashboard";
    } catch (xhr) {
      showAlert("#login-alert", getErrorMessage(xhr, "Unable to log in."), "danger");
    } finally {
      $button.prop("disabled", false);
    }
  });

  $(document).on("submit", "#register-form", async function (event) {
    event.preventDefault();
    const password = $("#register-password").val();
    const additionalErrors = password !== $("#register-confirm-password").val()
      ? [{ selector: "#register-confirm-password", message: "The passwords do not match." }]
      : [];
    if (!validateForm(this, "#register-alert", additionalErrors)) return;
    const $button = $(this).find("[type='submit']").prop("disabled", true);
    const email = $("#register-email").val().trim();
    const registrationData = {
      name: $("#register-name").val().trim(),
      email,
      password,
    };
    try {
      await authService.register(registrationData);
      window.location.hash = "login";
    } catch (xhr) {
      showAlert("#register-alert", getErrorMessage(xhr, "Unable to register."), "danger");
    } finally {
      $button.prop("disabled", false);
    }
  });

  $(document).on("submit", "#workout-form", async function (event) {
    event.preventDefault();
    const noteText = String($("#workout-notes").val() || "").trim();
    const additionalErrors = new Blob([noteText]).size > 65535
      ? [{ selector: "#workout-notes", message: "Notes must be no more than 65,535 UTF-8 bytes." }]
      : [];
    if (!validateForm(this, "#workouts-alert", additionalErrors)) return;
    const form = this;
    const id = $(form).find("[name='id']").val();
    const data = {
      title: $("#workout-title").val().trim(),
      workout_date: $("#workout-date").val(),
      notes: $("#workout-notes").val().trim(),
    };
    if (!id) data.user_id = Number(getSession().user.id);
    try {
      await workoutService.save(id, data);
      resetWorkoutForm();
      await loadWorkoutsPage();
    } catch (xhr) {
      showAlert("#workouts-alert", getErrorMessage(xhr, "Unable to save the workout."));
    }
  });

  $(document).on("click", "#workout-cancel", resetWorkoutForm);
  $(document).on("click", "[data-action='edit-workout']", function () {
    const workout = findById(pageWorkouts, $(this).data("id"));
    if (!workout) return;
    $("#workout-form [name='id']").val(workout.id);
    $("#workout-title").val(workout.title);
    $("#workout-date").val(String(workout.workout_date).slice(0, 10));
    $("#workout-notes").val(workout.notes || "");
    $("#workout-form-title").text("Edit workout");
    $("#workout-submit").text("Save");
    $("#workout-cancel").removeClass("d-none");
    $("#workout-title").trigger("focus");
  });
  $(document).on("click", "[data-action='delete-workout']", async function () {
    const id = $(this).data("id");
    if (!window.confirm("Delete this workout and its associated logs?")) return;
    try {
      await workoutService.remove(id);
      await loadWorkoutsPage();
    } catch (xhr) {
      showAlert("#workouts-alert", getErrorMessage(xhr, "Unable to delete the workout."));
    }
  });

  $(document).on("submit", "#log-form", async function (event) {
    event.preventDefault();
    if (!validateForm(this, "#workouts-alert")) return;
    const form = this;
    const id = $(form).find("[name='id']").val();
    const exerciseId = Number($("#log-exercise").val());
    const data = {
      workout_id: Number($("#log-workout").val()),
      exercise_id: exerciseId,
      sets: Number($("#log-sets").val()),
      reps: Number($("#log-reps").val()),
      weight: $("#log-weight").val() === "" ? null : Number($("#log-weight").val()),
    };
    try {
      await workoutLogService.save(id, data);
      resetLogForm();
      await loadWorkoutsPage();
    } catch (xhr) {
      showAlert("#workouts-alert", getErrorMessage(xhr, "Unable to save the workout log."));
    }
  });
  $(document).on("click", "#log-cancel", resetLogForm);
  $(document).on("click", "[data-action='edit-log']", function () {
    const log = findById(pageLogs, $(this).data("id"));
    if (!log) return;
    $("#log-form [name='id']").val(log.id);
    fillWorkoutOptions($("#log-workout"), pageWorkouts, log.workout_id);
    $("#log-exercise").val(log.exercise_id);
    $("#log-sets").val(log.sets);
    $("#log-reps").val(log.reps);
    $("#log-weight").val(log.weight ?? "");
    $("#log-form-title").text("Edit workout log");
    $("#log-submit").text("Save");
    $("#log-cancel").removeClass("d-none");
  });
  $(document).on("click", "[data-action='delete-log']", async function () {
    if (!window.confirm("Delete this workout log?")) return;
    try {
      await workoutLogService.remove($(this).data("id"));
      await loadWorkoutsPage();
    } catch (xhr) {
      showAlert("#workouts-alert", getErrorMessage(xhr, "Unable to delete the workout log."));
    }
  });

  $(document).on("submit", "#goal-form", async function (event) {
    event.preventDefault();
    const id = $("#goal-form [name='id']").val();
    const deadline = $("#goal-deadline").val();
    const additionalErrors = !id && deadline && deadline < getTodayDate()
      ? [{ selector: "#goal-deadline", message: "Deadline cannot be in the past." }]
      : [];
    if (!validateForm(this, "#goals-alert", additionalErrors)) return;
    const data = {
      user_id: Number(getSession().user.id),
      goal_type: $("#goal-type").val().trim(),
      target_value: Number($("#goal-target").val()),
      current_value: $("#goal-current").val() === "" ? 0 : Number($("#goal-current").val()),
      exercise_id: $("#goal-exercise").val() ? Number($("#goal-exercise").val()) : null,
      deadline: $("#goal-deadline").val() || null,
    };
    try {
      await goalService.save(id, data);
      resetEntityForm("#goal-form", "#goal-form-title", "#goal-submit", "#goal-cancel", "Create goal", "Save");
      await renderGoals();
    } catch (xhr) {
      showAlert("#goals-alert", getErrorMessage(xhr, "Unable to save the goal."));
    }
  });
  $(document).on("click", "#goal-cancel", function () {
    resetEntityForm("#goal-form", "#goal-form-title", "#goal-submit", "#goal-cancel", "Create goal", "Save");
    $("#goal-deadline").attr("min", getTodayDate());
  });
  $(document).on("click", "[data-action='edit-goal']", function () {
    const goal = findById(pageGoals, $(this).data("id"));
    if (!goal) return;
    $("#goal-form [name='id']").val(goal.id);
    $("#goal-type").val(goal.goal_type);
    $("#goal-target").val(goal.target_value);
    $("#goal-current").val(goal.current_value);
    fillExerciseOptions($("#goal-exercise"), pageExercises, goal.exercise_id || "", true);
    $("#goal-deadline").val(goal.deadline ? String(goal.deadline).slice(0, 10) : "");
    $("#goal-deadline").removeAttr("min");
    $("#goal-form-title").text("Edit goal");
    $("#goal-submit").text("Save");
    $("#goal-cancel").removeClass("d-none");
  });
  $(document).on("click", "[data-action='delete-goal']", async function () {
    if (!window.confirm("Delete this goal?")) return;
    try {
      await goalService.remove($(this).data("id"));
      await renderGoals();
    } catch (xhr) {
      showAlert("#goals-alert", getErrorMessage(xhr, "Unable to delete the goal."));
    }
  });

  $(document).on("submit", "#profile-form", async function (event) {
    event.preventDefault();
    if (!validateForm(this, "#profile-alert")) return;
    const user = getSession().user;
    const data = {
      name: $("#profile-name").val().trim(),
      email: $("#profile-email").val().trim(),
    };
    const password = $("#profile-password").val();
    if (password) data.password = password;
    try {
      const updatedUser = await userService.update(user.id, data);
      const session = getSession();
      saveSession(session.token, updatedUser);
      await loadProfile();
      showAlert("#profile-alert", "Profile updated.", "success");
    } catch (xhr) {
      showAlert("#profile-alert", getErrorMessage(xhr, "Unable to update the profile."));
    }
  });

  $(document).on("submit", "#user-form", async function (event) {
    event.preventDefault();
    const id = $("#user-form [name='id']").val();
    const password = $("#user-password").val().trim();
    const additionalErrors = (!id || password !== "") && password.length < 6
      ? [{ selector: "#user-password", message: "Password must be at least 6 characters." }]
      : [];
    if (!validateForm(this, "#users-alert", additionalErrors)) return;
    const data = {
      name: $("#user-name").val().trim(),
      email: $("#user-email").val().trim(),
      role: $("#user-role").val(),
    };
    if (!id || password !== "") data.password = password;
    try {
      await userService.save(id, data);
      resetEntityForm("#user-form", "#user-form-title", "#user-submit", "#user-cancel", "Create user", "Create");
      $("#user-password").prop("required", true);
      await renderUsers();
    } catch (xhr) {
      showAlert("#users-alert", getErrorMessage(xhr, "Unable to save the user."));
    }
  });
  $(document).on("click", "#user-cancel", function () {
    resetEntityForm("#user-form", "#user-form-title", "#user-submit", "#user-cancel", "Create user", "Create");
    $("#user-password").prop("required", true);
  });
  $(document).on("click", "[data-action='edit-user']", function () {
    const user = findById(pageUsers, $(this).data("id"));
    if (!user) return;
    $("#user-form [name='id']").val(user.id);
    $("#user-name").val(user.name);
    $("#user-email").val(user.email);
    $("#user-role").val(user.role);
    $("#user-password").val("").prop("required", false);
    $("#user-form-title").text("Edit user");
    $("#user-submit").text("Save");
    $("#user-cancel").removeClass("d-none");
  });
  $(document).on("click", "[data-action='delete-user']", async function () {
    if (!window.confirm("Delete this user?")) return;
    try {
      await userService.remove($(this).data("id"));
      await renderUsers();
    } catch (xhr) {
      showAlert("#users-alert", getErrorMessage(xhr, "Unable to delete the user."));
    }
  });

  $(document).on("submit", "#external-exercise-search-form", function (event) {
    event.preventDefault();
    if (!validateForm(this, "#exercises-alert")) return;
    const search = String($("#exercise-search").val() || "").trim();
    const $results = $("#external-exercise-results");
    const $button = $(this).find("[type='submit']");
    if (externalExerciseSearchRequest) externalExerciseSearchRequest.abort();
    $results.empty().attr("aria-busy", "true");
    $("<p>", { class: "col-12", role: "status" }).text("Searching...").appendTo($results);
    $button.prop("disabled", true);
    const request = externalExerciseService.search(search);
    externalExerciseSearchRequest = request;
    request
      .then((data) => {
        $results.empty().attr("aria-busy", "false");
        if (!Array.isArray(data) || data.length === 0) {
          $results.append($("<p>", { class: "col-12 text-body-secondary" }).text("No exercises found."));
          return;
        }
        data.forEach((exercise) => $results.append(renderExternalExerciseCard(exercise)));
      })
      .catch((error) => {
        $results.empty().attr("aria-busy", "false");
        if (error.name !== "AbortError" && error.status !== 401 && error.status !== 403) {
          $results.append($("<div>", { class: "col-12 alert alert-danger", role: "alert" }).text(getErrorMessage(error, "Exercise search failed.")));
        }
      })
      .finally(() => {
        if (externalExerciseSearchRequest === request) {
          externalExerciseSearchRequest = null;
          $button.prop("disabled", false);
        }
      });
  });

  updateNavigation();
  renderRoute();
  $(window).on("hashchange", renderRoute);
});
