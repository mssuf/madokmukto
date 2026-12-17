(function () {
  'use strict';
  var toggle = document.querySelector('.menu-toggle');
  var nav = document.querySelector('.main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      nav.classList.toggle('is-open', !expanded);
    });
  }
  document.querySelectorAll('[data-founder-share]').forEach(function (button) {
    button.addEventListener('click', function () {
      var url = window.location.href;
      if (navigator.share) {
        navigator.share({ title: document.title, url: url }).catch(function () {});
      } else if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () {
          var oldText = button.textContent;
          button.textContent = button.getAttribute('data-copied-label') || 'Copied';
          window.setTimeout(function () { button.textContent = oldText; }, 1800);
        }).catch(function () {});
      }
    });
  });
}());