window.viewService = {
  load(view) {
    return $.ajax({ url: `views/${view}.html?v=41`, dataType: "html" });
  },
};
