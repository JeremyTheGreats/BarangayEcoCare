(function () {
  const toast = document.querySelector("[data-dashboard-toast]");
  if (!toast) return;

  const closeButton = toast.querySelector(".dashboard-toast-close");
  let dismissTimer;
  let dismissed = false;

  function dismiss() {
    if (dismissed) return;
    dismissed = true;
    window.clearTimeout(dismissTimer);
    toast.dataset.dismissed = "true";
    window.setTimeout(() => {
      toast.hidden = true;
      toast.remove();
    }, 240);
  }

  function startDismissTimer() {
    window.clearTimeout(dismissTimer);
    dismissTimer = window.setTimeout(dismiss, 5000);
  }

  closeButton?.addEventListener("click", dismiss);
  toast.addEventListener("mouseenter", () => window.clearTimeout(dismissTimer));
  toast.addEventListener("mouseleave", startDismissTimer);
  toast.addEventListener("focusin", () => window.clearTimeout(dismissTimer));
  toast.addEventListener("focusout", startDismissTimer);
  startDismissTimer();
})();