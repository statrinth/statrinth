// Animated isometric maze background for the home page.
// Follows the site's existing theme (body.light-mode / body.dark-mode, else system setting).
const canvas = document.getElementById("maze-bg");
const ctx = canvas.getContext("2d");
const lightQuery = window.matchMedia("(prefers-color-scheme: light)");

function isLight() {
  const els = [document.body, document.documentElement];
  if (els.some(el => el.classList.contains("light-mode"))) return true;
  if (els.some(el => el.classList.contains("dark-mode"))) return false;
  return lightQuery.matches;
}

function makeMaze(cols, rows) {
  const W = cols * 2 + 1, H = rows * 2 + 1;
  const g = Array.from({ length: H }, () => Array(W).fill(1));
  const stack = [[0, 0]];
  const seen = new Set(["0,0"]);
  g[1][1] = 0;

  while (stack.length) {
    const [x, y] = stack[stack.length - 1];
    const options = [[1,0],[-1,0],[0,1],[0,-1]]
      .map(([dx, dy]) => [x + dx, y + dy, dx, dy])
      .filter(([nx, ny]) => nx >= 0 && ny >= 0 && nx < cols && ny < rows && !seen.has(nx + "," + ny));

    if (!options.length) { stack.pop(); continue; }
    const [nx, ny, dx, dy] = options[Math.floor(Math.random() * options.length)];
    g[y * 2 + 1 + dy][x * 2 + 1 + dx] = 0;
    g[ny * 2 + 1][nx * 2 + 1] = 0;
    seen.add(nx + "," + ny);
    stack.push([nx, ny]);
  }
  return g;
}

let maze = null;

function drawMaze() {
  const dpr = window.devicePixelRatio || 1;
  const w = window.innerWidth, h = window.innerHeight;
  canvas.width = w * dpr;
  canvas.height = h * dpr;
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

  const colors = isLight()
    ? { floor: "#dfe4ea", top: "#c9d0d9", left: "#b3bcc8", right: "#a3adbb" }
    : { floor: "#101319", top: "#232833", left: "#191d25", right: "#13161c" };

  ctx.fillStyle = colors.floor;
  ctx.fillRect(0, 0, w, h);

  const tile = 34;
  const height = 22;
  const size = Math.ceil(Math.hypot(w, h) / tile) + 4;
  if (!maze || maze.length < size) maze = makeMaze(Math.ceil(size / 2), Math.ceil(size / 2));

  const iso = (gx, gy) => ({
    x: (gx - gy) * tile * 0.75 + w / 2,
    y: (gx + gy) * tile * 0.43 - size * tile * 0.43 + h / 2,
  });

  const N = maze.length;
  for (let s = 0; s < N * 2; s++) {
    for (let gy = 0; gy < N; gy++) {
      const gx = s - gy;
      if (gx < 0 || gx >= N || !maze[gy][gx]) continue;

      const a = iso(gx, gy), b = iso(gx + 1, gy), c = iso(gx + 1, gy + 1), d = iso(gx, gy + 1);
      if (c.y < -50 || a.y > h + 80 || b.x < -50 || d.x > w + 50) continue;

      const lift = p => ({ x: p.x, y: p.y - height });
      poly(colors.left,  [d, c, lift(c), lift(d)]);
      poly(colors.right, [c, b, lift(b), lift(c)]);
      poly(colors.top,   [a, b, c, d].map(lift));
    }
  }
}

function poly(fill, pts) {
  ctx.beginPath();
  ctx.moveTo(pts[0].x, pts[0].y);
  for (let i = 1; i < pts.length; i++) ctx.lineTo(pts[i].x, pts[i].y);
  ctx.closePath();
  ctx.fillStyle = fill;
  ctx.fill();
}

let resizeTimer;
window.addEventListener("resize", () => {
  clearTimeout(resizeTimer);
  resizeTimer = setTimeout(drawMaze, 150);
});

// Redraw when the theme toggle (home-page.js) or the system setting changes the theme
const observer = new MutationObserver(drawMaze);
observer.observe(document.body, { attributes: true, attributeFilter: ["class"] });
observer.observe(document.documentElement, { attributes: true, attributeFilter: ["class"] });
lightQuery.addEventListener("change", drawMaze);

drawMaze();
