/*
 * Student photo upload box (Dropzone) that accepts iPhone HEIC photos.
 * A HEIC/HEIF photo is converted to JPG in the browser before it is sent;
 * the server converts it too if this step did not run.
 *
 * Usage: rindaPhotoDropzone('#my-dropzone', { params: { csrf_token: '...' } });
 */
(function (window) {
  'use strict';

  var scriptSrc = (document.currentScript && document.currentScript.src) || '';
  var base = scriptSrc ? scriptSrc.replace(/[^\/]*$/, '') : '';
  var CDN = 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js';
  var loading = null;

  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = src;
      s.onload = function () { window.heic2any ? resolve(window.heic2any) : reject(new Error('not loaded')); };
      s.onerror = function () { reject(new Error('could not load ' + src)); };
      document.head.appendChild(s);
    });
  }

  function loadHeic2any() {
    if (window.heic2any) return Promise.resolve(window.heic2any);
    if (!loading) {
      loading = loadScript(base + 'heic2any.min.js').catch(function () { return loadScript(CDN); });
      loading.catch(function () { loading = null; });
    }
    return loading;
  }

  function isHeic(file) {
    var t = (file.type || '').toLowerCase();
    return t === 'image/heic' || t === 'image/heif' || /\.(heic|heif)$/i.test(file.name || '');
  }

  function jpgName(name) {
    return String(name || 'photo').replace(/\.(heic|heif)$/i, '') + '.jpg';
  }

  function messageOf(resp) {
    if (!resp) return 'Upload failed. Please try again.';
    if (typeof resp === 'string') {
      try { var j = JSON.parse(resp); if (j && j.message) return j.message; } catch (e) { /* plain text */ }
      return resp.length > 300 ? 'Upload failed. Please try again.' : resp;
    }
    return resp.message || resp.error || 'Upload failed. Please try again.';
  }

  function popup(msg, ok) {
    if (typeof window.displayPopup === 'function') window.displayPopup(msg, ok);
  }

  window.rindaPhotoDropzone = function (selector, opts) {
    opts = opts || {};
    if (window.Dropzone) window.Dropzone.autoDiscover = false;
    var settings = {
      url: 'upload.php',
      paramName: 'file',
      maxFiles: null,
      maxFilesize: 10,
      acceptedFiles: 'image/jpeg,image/png,image/webp,image/gif,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.gif,.heic,.heif',
      dictDefaultMessage: 'Drop a photo here or click to choose (JPG, PNG or iPhone HEIC)',
      dictInvalidFileType: 'Please choose a JPG, PNG, WEBP, GIF or iPhone HEIC photo.',
      params: opts.params || {},
      // Big phone photos are shrunk to 1600px before upload, so they fit
      // small server upload limits (never enlarged).
      resizeWidth: 1600,
      resizeHeight: 1600,
      resizeMethod: 'contain',
      resizeQuality: 0.85,
      transformFile: function (file, done) {
        var dz = this;
        if (!isHeic(file)) {
          if (/^image\/(jpeg|png|webp)$/i.test(file.type || '')) {
            dz.resizeImage(file, 1600, 1600, 'contain', done);
          } else {
            done(file);
          }
          return;
        }
        if (file.previewElement) {
          var n = file.previewElement.querySelector('[data-dz-name]');
          if (n) n.textContent = 'Converting iPhone photo to JPG…';
        }
        loadHeic2any().then(function (heic2any) {
          return heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 });
        }).then(function (out) {
          var blob = Array.isArray(out) ? out[0] : out;
          var name = jpgName(file.name);
          file.upload.filename = name;
          if (file.previewElement) {
            var n2 = file.previewElement.querySelector('[data-dz-name]');
            if (n2) n2.textContent = name;
          }
          try { dz.emit('thumbnail', file, URL.createObjectURL(blob)); } catch (e) { /* preview only */ }
          blob.name = name;
          dz.resizeImage(blob, 1600, 1600, 'contain', done);
        }).catch(function () {
          // Could not convert here: send the original, the server will try.
          done(file);
        });
      },
      success: function (file, resp) {
        if (resp && typeof resp === 'object' && resp.success === false) {
          this.emit('error', file, messageOf(resp));
          return;
        }
        if (file.previewElement) file.previewElement.classList.add('dz-success');
        var name = resp && resp.filename;
        var img = opts.photo ? document.querySelector(opts.photo) : null;
        if (img && name) {
          img.src = img.src.replace(/[^\/?]*(\?.*)?$/, name + '?v=' + Date.now());
        }
        popup((resp && resp.message) || 'Profile photo updated.', true);
      },
      error: function (file, resp) {
        var msg = messageOf(resp);
        if (file.previewElement) {
          file.previewElement.classList.add('dz-error');
          var el = file.previewElement.querySelector('[data-dz-errormessage]');
          if (el) el.textContent = msg;
        }
        popup(msg, false);
      }
    };
    var el = typeof selector === 'string' ? document.querySelector(selector) : selector;
    if (!el || !window.Dropzone) return null;
    return new window.Dropzone(el, settings);
  };
})(window);
