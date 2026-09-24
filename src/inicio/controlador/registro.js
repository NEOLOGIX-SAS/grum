const paramsURL = new URLSearchParams(window.location.search);

if (paramsURL.has("msg")) {
  alert(paramsURL.get("msg"));
}
