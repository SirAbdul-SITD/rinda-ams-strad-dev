/* Files are checked before they are sent: on <input type="file" data-max="2097152" data-most="2 MB"> (upload_attrs() in
   includes/form-tools.php) a file that is empty or too large is refused at once, with the reason under it, and a big photo is
   made smaller first. If a photo cannot be made smaller it stays as it is. PDF and documents are never changed. */
(function () {
  "use strict";
  if (window.rindaFile) return;
  var BIG = 900000;
  function words(n) { return n < 1048576 ? Math.max(1, Math.round(n / 1024)) + " KB" : (n / 1048576).toFixed(1) + " MB"; }

  /* Phone photos are often 5 MB and more: a copy of at most 2000 dots is still easy to read. Smaller again only when it must be. */
  function shrink(file, max) {
    return new Promise(function (done) {
      if (!/^image\/(jpeg|png|webp|heic|heif)$/.test(file.type) || file.size < Math.min(BIG, max || BIG)) return done(file);
      var img = new Image(), url = URL.createObjectURL(file), over = false, timer = setTimeout(function () { end(file); }, 20000);
      function end(f) { if (over) return; over = true; clearTimeout(timer); URL.revokeObjectURL(url); done(f); }
      img.onerror = function () { end(file); };
      img.onload = function () {
        var steps = [[2000, 0.85], [1600, 0.8], [1200, 0.7]], best = null;
        (function next() {
          var s = steps.shift();
          if (over) return;
          if (!s) return end(best || file);
          try {
            var k = Math.min(1, s[0] / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement("canvas"), x = c.getContext("2d");
            c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
            x.fillStyle = "#fff"; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(function (b) {
              if (b && b.size < (best || file).size) best = new File([b], file.name.replace(/\.\w+$/, "") + ".jpg", { type: "image/jpeg" });
              if (!max || (best || file).size <= max) end(best || file); else next();
            }, "image/jpeg", s[1]);
          } catch (e) { end(file); }
        })();
      };
      img.src = url;
    });
  }
  /* why a file cannot be sent, or "" */
  function problem(file, max, most) {
    if (!file.size) return "This file is empty. Please choose another one.";
    return max && file.size > max ? "This file is " + words(file.size) + ". The limit is " + most + ". Please choose a smaller one." : "";
  }
  /* puts the smaller photo in the box; false when this browser cannot */
  function put(input, file) {
    try { var t = new DataTransfer(); t.items.add(file); input.files = t.files; return input.files[0] === file || input.files[0].size === file.size; } catch (e) { return false; }
  }

  document.addEventListener("change", function (e) {
    var input = e.target;
    if (!input.matches || !input.matches("input[type=file][data-max]")) return;
    var file = input.files[0], max = +input.getAttribute("data-max"), said = input.rindaSaid;
    if (!said) { said = input.rindaSaid = document.createElement("small"); said.setAttribute("role", "status"); input.insertAdjacentElement("afterend", said); }
    function say(text, bad) { said.className = "form-text" + (bad ? " text-danger" : " text-muted"); said.textContent = text; input.setCustomValidity(bad ? text : ""); }
    say("");
    if (!file) return;
    if (!/^image\//.test(file.type) || !file.size) { return say(problem(file, max, input.getAttribute("data-most")), true); }
    said.textContent = "Getting the photo ready…";
    input.setCustomValidity("The photo is being made ready. Please try again in a moment.");
    shrink(file, max).then(function (f) {
      if (input.files[0] !== file) return;   /* another one was chosen meanwhile */
      if (f !== file && !put(input, f)) f = file;
      var why = problem(f, max, input.getAttribute("data-most"));
      say(why || (f !== file ? "Photo ready: " + words(f.size) + "." : ""), !!why);
    });
  });
  window.rindaFile = { shrink: shrink, problem: problem, put: put, words: words };
})();
