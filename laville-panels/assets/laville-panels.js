(function () {
  function initPanels(root) {
    var panels = Array.prototype.slice.call(root.querySelectorAll('.laville-panel'));
    if (!panels.length) return;

    function setActive(panel) {
      panels.forEach(function (p) {
        p.classList.toggle('is-active', p === panel);
      });
    }

    panels.forEach(function (panel) {
      panel.addEventListener('mouseenter', function () {
        if (window.matchMedia('(min-width: 981px)').matches) {
          setActive(panel);
        }
      });

      panel.addEventListener('focus', function () {
        setActive(panel);
      });

      panel.addEventListener('click', function (e) {
        var isMobile = window.matchMedia('(max-width: 980px)').matches;
        if (!isMobile) return;

        if (!panel.classList.contains('is-active')) {
          e.preventDefault();
          setActive(panel);
        }
      });
    });

    root.addEventListener('mouseleave', function () {
      if (window.matchMedia('(min-width: 981px)').matches) {
        setActive(panels[0]);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.laville-panels').forEach(initPanels);
  });
})();
