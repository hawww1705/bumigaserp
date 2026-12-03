/**
 * Bumigas Glassy Dashboard — UI interactions (sidebar, dropdowns, modals, density toggle, formatting).
 */
(function () {
  'use strict';

  // Format angka Indonesia (untuk pratinjau JS — perhitungan resmi tetap di server)
  window.BumigasFmt = {
    number: function (val, decimals) {
      if (val === null || val === undefined || isNaN(val)) return '-';
      var d = decimals === undefined ? 2 : decimals;
      var neg = val < 0;
      var abs = Math.abs(Number(val));
      var parts = abs.toFixed(d).split('.');
      parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      return (neg ? '-' : '') + (d > 0 ? parts.join(',') : parts[0]);
    },
    rp: function (val, decimals) {
      if (val === null || val === undefined || isNaN(val)) return '-';
      var neg = val < 0;
      return (neg ? '-Rp ' : 'Rp ') + this.number(Math.abs(Number(val)), decimals === undefined ? 0 : decimals);
    },
    usd: function (val, decimals) {
      if (val === null || val === undefined || isNaN(val)) return '-';
      var neg = val < 0;
      return (neg ? '-US$ ' : 'US$ ') + this.number(Math.abs(Number(val)), decimals === undefined ? 2 : decimals);
    },
    pct: function (val, decimals) {
      if (val === null || val === undefined || isNaN(val)) return '-';
      return this.number(Number(val), decimals === undefined ? 2 : decimals) + '%';
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    // 1. Sidebar collapse (desktop) & drawer (mobile)
    var collapseBtn = document.getElementById('sidebarCollapseBtn');
    var mobileBtn = document.getElementById('mobileMenuBtn');
    var backdrop = document.getElementById('sidebarBackdrop');

    if (localStorage.getItem('bumigas_sidebar_collapsed') === '1' && window.innerWidth > 1024) {
      document.body.classList.add('sidebar-collapsed');
    }

    if (collapseBtn) {
      collapseBtn.addEventListener('click', function () {
        document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('bumigas_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
      });
    }

    if (mobileBtn) {
      mobileBtn.addEventListener('click', function () {
        document.body.classList.toggle('sidebar-open');
      });
    }

    if (backdrop) {
      backdrop.addEventListener('click', function () {
        document.body.classList.remove('sidebar-open');
      });
    }

    // 2. Dropdowns
    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var parent = btn.closest('.dropdown');
        var wasOpen = parent.classList.contains('is-open');
        document.querySelectorAll('.dropdown.is-open').forEach(function (d) {
          d.classList.remove('is-open');
        });
        if (!wasOpen) {
          parent.classList.add('is-open');
        }
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown.is-open').forEach(function (d) {
          d.classList.remove('is-open');
        });
      }
    });

    // 3. Modals
    document.querySelectorAll('[data-modal-open]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        var targetId = trigger.getAttribute('data-modal-open');
        var modal = document.getElementById(targetId);
        if (modal) {
          modal.classList.add('is-open');
          var focusEl = modal.querySelector('textarea, input, button');
          if (focusEl) setTimeout(function () { focusEl.focus(); }, 60);
        }
      });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var modal = btn.closest('.modal-backdrop');
        if (modal) modal.classList.remove('is-open');
      });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (backdropEl) {
      backdropEl.addEventListener('click', function (e) {
        if (e.target === backdropEl) {
          backdropEl.classList.remove('is-open');
        }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.is-open').forEach(function (m) {
          m.classList.remove('is-open');
        });
        document.body.classList.remove('sidebar-open');
      }
    });

    // 4. Accordion toggles
    document.querySelectorAll('[data-accordion-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var section = btn.closest('.accordion-section');
        if (section) {
          section.classList.toggle('is-collapsed');
          btn.setAttribute('aria-expanded', section.classList.contains('is-collapsed') ? 'false' : 'true');
        }
      });
    });

    // 5. Table density toggle (Nyaman / Padat)
    document.querySelectorAll('[data-density-target]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var tableId = btn.getAttribute('data-density-target');
        var mode = btn.getAttribute('data-density');
        var table = document.getElementById(tableId);
        if (!table) return;
        table.classList.toggle('is-compact', mode === 'compact');
        btn.parentElement.querySelectorAll('.density-btn').forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });
      });
    });
  });
})();
