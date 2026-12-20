(function () {
  'use strict';

  var root = document.documentElement;
  var started = Date.now();
  var finished = false;
  root.classList.add('is-loading');

  function finish() {
    if (finished) return;
    finished = true;
    var loader = document.getElementById('siteLoader');
    if (loader) {
      loader.classList.add('is-hidden');
      loader.setAttribute('aria-hidden', 'true');
    }
    window.setTimeout(function () {
      root.classList.remove('is-loading');
      if (loader && loader.parentNode) loader.parentNode.removeChild(loader);
    }, 260);
  }

  function loaded() {
    window.setTimeout(finish, Math.max(0, 350 - (Date.now() - started)));
  }

  if (document.readyState === 'complete') loaded();
  else window.addEventListener('load', loaded, { once: true });

  window.setTimeout(finish, 4000);
}());
