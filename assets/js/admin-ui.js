(function () {
  'use strict';

  function enhanceTable(table) {
    if (!table || table.getAttribute('data-admin-enhanced') === '1') return;
    if (!table.querySelector('thead') || !table.tBodies || !table.tBodies.length) return;
    if (table.closest && table.closest('.receipt')) return;

    var tbody = table.tBodies[0];
    var rows = Array.prototype.filter.call(tbody.children, function (node) {
      return node && node.tagName === 'TR';
    });
    if (rows.length < 13) return;

    table.setAttribute('data-admin-enhanced', '1');
    var wrapper = table.closest ? table.closest('.table-wrap,.table-responsive,.table') : null;
    wrapper = wrapper || table.parentNode;

    var toolbar = document.createElement('div');
    toolbar.className = 'admin-table-toolbar';
    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'admin-table-search';
    search.placeholder = 'এই তালিকায় খুঁজুন…';
    search.setAttribute('aria-label', 'বর্তমান তালিকার রেকর্ড খুঁজুন');
    search.autocomplete = 'off';

    var count = document.createElement('span');
    count.className = 'admin-table-count';
    count.setAttribute('aria-live', 'polite');

    var pager = document.createElement('div');
    pager.className = 'admin-table-pagination';
    var previous = document.createElement('button');
    previous.type = 'button';
    previous.textContent = 'আগের';
    previous.disabled = true;
    var pageLabel = document.createElement('span');
    pageLabel.className = 'admin-table-page-label';
    var next = document.createElement('button');
    next.type = 'button';
    next.textContent = 'পরের';
    next.disabled = rows.length <= 20;
    pager.appendChild(previous);
    pager.appendChild(pageLabel);
    pager.appendChild(next);
    toolbar.appendChild(search);
    toolbar.appendChild(count);
    toolbar.appendChild(pager);
    wrapper.parentNode.insertBefore(toolbar, wrapper);

    var page = 1;
    var pageSize = 20;
    var filtered = rows.slice();

    function render() {
      var query = search.value.trim().toLocaleLowerCase();
      filtered = rows.filter(function (row) {
        return !query || row.textContent.toLocaleLowerCase().indexOf(query) !== -1;
      });
      var pages = Math.max(1, Math.ceil(filtered.length / pageSize));
      page = Math.min(Math.max(1, page), pages);
      var start = (page - 1) * pageSize;
      var end = start + pageSize;
      rows.forEach(function (row) { row.hidden = true; });
      filtered.slice(start, end).forEach(function (row) { row.hidden = false; });
      count.textContent = filtered.length + ' / ' + rows.length + 'টি রেকর্ড';
      pageLabel.textContent = 'পৃষ্ঠা ' + page + ' / ' + pages;
      previous.disabled = page <= 1;
      next.disabled = page >= pages;
      pager.hidden = filtered.length <= pageSize;
    }

    search.addEventListener('input', function () { page = 1; render(); });
    previous.addEventListener('click', function () { page -= 1; render(); });
    next.addEventListener('click', function () { page += 1; render(); });
    render();
  }

  function initNavigation() {
    var header = document.querySelector('.admin-shell-header');
    var toggle = header ? header.querySelector('.admin-menu-toggle') : null;
    var nav = header ? header.querySelector('#admin-module-nav-list') : null;
    if (!toggle || !nav) return;
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'প্রশাসনিক মেনু বন্ধ করুন' : 'প্রশাসনিক মেনু খুলুন');
      header.classList.toggle('is-menu-open', open);
    });
    nav.addEventListener('click', function (event) {
      if (event.target && event.target.closest && event.target.closest('a')) {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'প্রশাসনিক মেনু খুলুন');
        header.classList.remove('is-menu-open');
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && header.classList.contains('is-menu-open')) {
        toggle.setAttribute('aria-expanded', 'false');
        header.classList.remove('is-menu-open');
        toggle.focus();
      }
    });
  }

  function initPageIdentity() {
    var path = window.location.pathname.split('/').pop() || 'dashboard.php';
    var page = path.replace(/\.php$/i, '').replace(/[^a-z0-9-]/gi, '');
    if (page) {
      document.body.classList.add('admin-page-' + page);
      document.body.setAttribute('data-admin-page', page);
    }
  }

  function initMainLandmark() {
    var target = document.getElementById('admin-main-content');
    if (target) return;
    var main = document.querySelector('main');
    if (!main) return;
    main.id = 'admin-main-content';
    if (!main.hasAttribute('tabindex')) main.setAttribute('tabindex', '-1');
  }

  function init() {
    initMainLandmark();
    initPageIdentity();
    initNavigation();
    Array.prototype.forEach.call(document.querySelectorAll('table'), enhanceTable);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
