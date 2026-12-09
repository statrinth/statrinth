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

/* About popup */
const aboutDialog = document.getElementById("about-dialog");
if (aboutDialog) {
  document.getElementById("info-btn").addEventListener("click", () => aboutDialog.showModal());
  document.getElementById("about-close").addEventListener("click", () => aboutDialog.close());
  aboutDialog.addEventListener("click", e => { if (e.target === aboutDialog) aboutDialog.close(); });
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
        setText("intake-phase", sentenceCase(String(status.phase || "").replace(/[-??]+/g, " ")));
        setText("intake-detail", status.detail);
        setText("intake-started", formatTime(status.started_at));
        setText("intake-updated", formatTime(status.updated_at));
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
      message.textContent = "Unable to load status. Trying again?";
    }
    if (statusDialog.open) timer = setTimeout(refreshStatus, 10000);
  }
  document.getElementById("status-btn").addEventListener("click", () => {
    statusDialog.showModal();
    message.textContent = "Loading status?";
    details.hidden = true;
    refreshStatus();
  });
  document.getElementById("status-close").addEventListener("click", () => statusDialog.close());
  statusDialog.addEventListener("click", event => { if (event.target === statusDialog) statusDialog.close(); });
  statusDialog.addEventListener("close", () => { clearTimeout(timer); request?.abort(); });
}
