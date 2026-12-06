/* KaajBondhu - Dashboard helpers */
(function () {
  // Confirm destructive actions marked with data-confirm
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(el.getAttribute('data-confirm'))) e.preventDefault();
    });
  });
})();
