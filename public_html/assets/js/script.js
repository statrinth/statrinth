if (window.lucide) lucide.createIcons();

const navbar = document.querySelector(".navbar");
if (navbar) {
  const updateNavbar = () => navbar.classList.toggle("is-scrolled", window.scrollY > 0);
  window.addEventListener("scroll", updateNavbar, { passive: true });
  updateNavbar();
}

const root = document.documentElement;

const toggle = document.getElementById("theme-toggle");

function setTheme(theme) {
  root.dataset.theme = theme;
  toggle.setAttribute("aria-label", theme === "dark" ? "Switch to light mode" : "Switch to dark mode");
  try { localStorage.setItem("statrinth-theme", theme); } catch (e) { }
  drawMaze();
}

toggle.addEventListener("click", () => setTheme(root.dataset.theme === "dark" ? "light" : "dark"));

let saved = "dark";
try { saved = localStorage.getItem("statrinth-theme") || "dark"; } catch (e) { }
setTheme(saved);

function closeDialog(dialog) {
  if (!dialog.open || dialog.classList.contains("is-closing")) return;
  if (!matchMedia("(max-width: 800px)").matches || matchMedia("(prefers-reduced-motion: reduce)").matches) {
    dialog.close();
    return;
  }
  dialog.classList.add("is-closing");
  let timeout;
  const finish = () => {
    clearTimeout(timeout);
    dialog.removeEventListener("animationend", onAnimationEnd);
    dialog.classList.remove("is-closing");
    if (dialog.open) dialog.close();
  };
  const onAnimationEnd = event => { if (event.target === dialog && event.animationName === "dialog-slide-out") finish(); };
  dialog.addEventListener("animationend", onAnimationEnd);
  timeout = setTimeout(finish, 400);
}

function openDialog(dialog) {
  if (dialog.open) return;
  document.querySelectorAll(".about-dialog[open]").forEach(other => {
    other.classList.remove("is-closing");
    other.close();
  });
  if (matchMedia("(max-width: 800px)").matches) {
    dialog.show();
  } else {
    dialog.showModal();
  }
}

document.addEventListener("keydown", event => {
  if (event.key !== "Escape") return;
  const dialog = document.querySelector(".about-dialog[open]");
  if (dialog && matchMedia("(max-width: 800px)").matches) {
    event.preventDefault();
    closeDialog(dialog);
  }
});
document.addEventListener("click", event => {
  if (!matchMedia("(max-width: 800px)").matches || event.target.closest(".about-dialog, #info-btn, #status-btn")) return;
  const dialog = document.querySelector(".about-dialog[open]");
  if (dialog) closeDialog(dialog);
});

/* About popup */
const aboutDialog = document.getElementById("about-dialog");
if (aboutDialog) {
  document.getElementById("info-btn").addEventListener("click", () => {
    if (aboutDialog.open) closeDialog(aboutDialog);
    else openDialog(aboutDialog);
  });
  document.getElementById("about-close").addEventListener("click", () => closeDialog(aboutDialog));
  aboutDialog.addEventListener("cancel", e => { e.preventDefault(); closeDialog(aboutDialog); });
  aboutDialog.addEventListener("click", e => { if (e.target === aboutDialog) closeDialog(aboutDialog); });
}

const statusDialog = document.getElementById("status-dialog");
if (statusDialog) {
  const message = document.getElementById("status-message");
  const details = document.getElementById("status-details");
  let timer;
  let request;
  const setText = (id, value) => { document.getElementById(id).textContent = value || "?"; };
  const sentenceCase = value => String(value || "").toLocaleLowerCase().replace(/^\s*\p{L}/u, letter => letter.toLocaleUpperCase());
  const formatTime = value => {
    if (!value) return "?";
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
  };
  async function refreshStatus() {
    request = new AbortController();
    try {
      const response = await fetch("intake-status.php", { cache: "no-store", signal: request.signal });
      if (!response.ok) throw new Error("Status unavailable");
      const status = await response.json();
      if (!status.status) {
        details.hidden = true;
        message.textContent = "No status information available.";
      } else {
        setText("intake-status", sentenceCase(status.status));
        setText("intake-phase", sentenceCase(String(status.phase || "").replace(/[-_\u2013\u2014]+/g, " ")));
        setText("intake-detail", status.detail);
        setText("intake-started", formatTime(status.started_at));
        setText("intake-updated", formatTime(status.updated_at));
        const showNext = String(status.status).toLowerCase() === "success" && String(status.phase || "").toLowerCase() === "complete";
        document.getElementById("intake-next-label").hidden = !showNext;
        const next = document.getElementById("intake-next");
        next.hidden = !showNext;
        if (showNext) {
          const updatedTime = status.updated_at ? Date.parse(status.updated_at) : NaN;
          next.textContent = Number.isFinite(updatedTime)
            ? new Date(Math.ceil((updatedTime + 30 * 60000) / 600000) * 600000).toLocaleString()
            : "Not available";
        }
        const progress = Number(status.progress);
        const total = Number(status.total);
        const bar = document.getElementById("intake-progress");
        if (Number.isFinite(total) && total > 0 && Number.isFinite(progress)) {
          bar.max = total;
          bar.value = Math.max(0, Math.min(total, progress));
          setText("intake-progress-text", `${progress.toLocaleString()} / ${total.toLocaleString()}`);
        } else {
          bar.removeAttribute("value");
          setText("intake-progress-text", "Not available");
        }
        message.textContent = "";
        details.hidden = false;
      }
    } catch (error) {
      if (error.name === "AbortError") return;
      details.hidden = true;
      message.textContent = "Unable to load status. Trying again...";
    }
    if (statusDialog.open) timer = setTimeout(refreshStatus, 5000);
  }
  document.getElementById("status-btn").addEventListener("click", () => {
    if (statusDialog.open) {
      closeDialog(statusDialog);
      return;
    }
    openDialog(statusDialog);
    details.hidden = true;
    refreshStatus();
  });
  document.getElementById("status-close").addEventListener("click", () => closeDialog(statusDialog));
  statusDialog.addEventListener("cancel", event => { event.preventDefault(); closeDialog(statusDialog); });
  statusDialog.addEventListener("click", event => { if (event.target === statusDialog) closeDialog(statusDialog); });
  statusDialog.addEventListener("close", () => { clearTimeout(timer); request?.abort(); });
}
