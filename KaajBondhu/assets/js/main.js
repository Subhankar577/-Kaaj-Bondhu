/* KaajBondhu - Main JS: mobile nav, helpers */
(function () {
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  // Auto-dismiss alerts after 6s
  document.querySelectorAll('.alert').forEach(function (el) {
    setTimeout(function () { el.style.opacity = '0'; el.style.transition = 'opacity .5s'; setTimeout(function(){ el.remove(); }, 500); }, 6000);
  });
})();
