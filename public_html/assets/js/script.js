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
