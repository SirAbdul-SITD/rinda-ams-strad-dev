"use strict";
/* Colours for charts and small scripts, and the light/dark switch.
   Replaces the older js/config.js and keeps its names (base, extend, colors, chartColors, modeSwitch),
   because many pages use them. The values come from rinda.css, so charts match the page. */
var rindaRoot = document.documentElement, rindaCss = getComputedStyle(rindaRoot);
function rindaTok(name, fallback) { var v = rindaCss.getPropertyValue(name).trim(); return v || fallback; }
var base = {
  defaultFontFamily: "Inter, sans-serif",
  primaryColor: rindaTok("--accent", "#2456d3"), secondaryColor: rindaTok("--text-2", "#4f535b"),
  successColor: rindaTok("--chart-3", "#00b894"), warningColor: rindaTok("--chart-4", "#f2a600"),
  infoColor: rindaTok("--chart-7", "#6a4ce2"), dangerColor: rindaTok("--chart-8", "#ec4647"),
  darkColor: rindaTok("--text", "#16181e"), lightColor: rindaTok("--surface-2", "#f4f5f7")
};
var extend = {
  primaryColor: base.primaryColor, primaryColorLight: rindaTok("--accent-line", "#b6ceff"), primaryColorLighter: rindaTok("--accent-subtle-2", "#dde8ff"),
  primaryColorDark: rindaTok("--accent-hover", "#1847c3"), primaryColorDarker: rindaTok("--accent-press", "#103baf")
};
base.primaryColorLight = extend.primaryColorLight; base.primaryColorLighter = extend.primaryColorLighter;
base.primaryColorDark = extend.primaryColorDark; base.primaryColorDarker = extend.primaryColorDarker;
var chartColors = [1, 2, 3, 4, 5, 6, 7, 8].map(function (i) { return rindaTok("--chart-" + i, base.primaryColor); });
var colors = {
  bodyColor: rindaTok("--text-2", "#4f535b"), headingColor: rindaTok("--text", "#16181e"), borderColor: rindaTok("--border", "#e3e4e7"),
  backgroundColor: rindaTok("--surface", "#ffffff"), mutedColor: rindaTok("--text-3", "#686c73"), chartTheme: rindaRoot.getAttribute("data-theme") === "dark" ? "dark" : "light"
};
function rindaBar() {
  var m = document.querySelector('meta[name="theme-color"]'), dark = rindaRoot.getAttribute("data-theme") === "dark", phone = window.matchMedia && matchMedia("(max-width:767.98px)").matches;
  if (m) m.setAttribute("content", dark ? (phone ? "#000000" : "#121316") : (phone ? "#f2f2f7" : "#ffffff"));
}
rindaBar();
function modeSwitch() {
  var next = rindaRoot.getAttribute("data-theme") === "dark" ? "light" : "dark";
  rindaRoot.setAttribute("data-theme", next);
  try { localStorage.setItem("mode", next); } catch (e) { /* private window: the choice lasts for this page only */ }
  rindaBar();
  return next;
}
var rindaSwitch = modeSwitch; /* an older script may put its own modeSwitch in place of this one */
/* Paper is white: a page in dark mode prints in its light colours */
window.addEventListener("beforeprint", function () { if (rindaRoot.getAttribute("data-theme") === "dark") { rindaRoot.setAttribute("data-theme", "light"); rindaRoot.setAttribute("data-was-dark", ""); } });
window.addEventListener("afterprint", function () { if (rindaRoot.hasAttribute("data-was-dark")) { rindaRoot.removeAttribute("data-was-dark"); rindaRoot.setAttribute("data-theme", "dark"); } });
/* The older js/apps.js reloads the page on this click; that is only needed when a chart is on the page,
   because the colours of a drawn chart are fixed. */
document.addEventListener("click", function (e) {
  if (!e.target.closest || !e.target.closest("#modeSwitcher, [data-mode-toggle]")) return;
  e.preventDefault(); e.stopPropagation();
  rindaSwitch();
  rindaRoot.classList.add("mode-turn"); setTimeout(function () { rindaRoot.classList.remove("mode-turn"); }, 450);
  if (document.querySelector("canvas, .apexcharts-canvas")) location.reload();
}, true);

/* From page to page (phones, see the end of rinda.css): which way the new page comes, and the chosen chip or tab, which glides.
   This must be known before the page is first drawn, so it is here and not in rinda.js. */
function rindaGlide() {
  var x = document.querySelector(".main-content .chips [aria-current], .main-content .chips .active, .main-content .nav-tabs .active");
  if (x && x.getClientRects().length) x.style.viewTransitionName = "chosen";
}
window.addEventListener("pageswap", function (e) {
  if (!e.viewTransition) return;
  rindaGlide();
  e.viewTransition.ready.catch(function () {}); e.viewTransition.finished.catch(function () {});   /* the next page may have none */
});
window.addEventListener("pagereveal", function (e) {
  var t = e.viewTransition, a = window.navigation && navigation.activation, way = "";
  try {
    var said = JSON.parse(sessionStorage.getItem("rinda-slide") || "null");
    sessionStorage.removeItem("rinda-slide");   /* always, so that a later page does not use it */
    if (!t) return;
    if (a && a.navigationType === "traverse") way = a.from && a.entry.index > a.from.index ? "next" : "back";
    else if (said && Date.now() - said.at < 20000) way = said.way;
  } catch (x) { /* then it only fades */ }
  if (!t) return;
  if (way) rindaRoot.setAttribute("data-slide", way);
  rindaGlide();
  function done() { rindaRoot.removeAttribute("data-slide"); }
  t.finished.then(done, done);
  t.ready.catch(done);   /* the browser may skip it, e.g. when the phone is turned */
});

/* Older pages still load js/config.js, which switches two style sheets by id. Where a page does not have them, give it empty ones. */
["lightTheme", "darkTheme"].forEach(function (id) { if (!document.getElementById(id)) { var l = document.createElement("link"); l.id = id; document.head.appendChild(l); } });
