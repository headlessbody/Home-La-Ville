(function () {
  function renderDebug(root, panels) {
    var host = document.createElement('div');
    host.className = 'laville-debug';

    var lines = [];
    var rootStyle = window.getComputedStyle(root);
    lines.push('LaVille Debug');
    lines.push('root size: ' + Math.round(root.getBoundingClientRect().width) + 'x' + Math.round(root.getBoundingClientRect().height));
    lines.push('root display: ' + rootStyle.display + ' | visibility: ' + rootStyle.visibility + ' | opacity: ' + rootStyle.opacity);

    panels.forEach(function (panel, i) {
      var s = window.getComputedStyle(panel);
      var c = panel.querySelector('.laville-panel__content');
      var cs = c ? window.getComputedStyle(c) : null;
      var bgImg = panel.querySelector('.laville-panel__bgimg');
      var bgState = bgImg
        ? ('img=' + bgImg.currentSrc + ' complete=' + bgImg.complete + ' w=' + bgImg.naturalWidth + ' h=' + bgImg.naturalHeight)
        : 'img=missing';
      var r = panel.getBoundingClientRect();
      var cx = Math.floor(r.left + r.width / 2);
      var cy = Math.floor(r.top + r.height / 2);
      var topEl = document.elementFromPoint(cx, cy);
      var topState = topEl
        ? ('top=' + topEl.tagName.toLowerCase() + (topEl.className ? '.' + String(topEl.className).trim().replace(/\s+/g, '.') : ''))
        : 'top=none';
      lines.push(
        'panel ' + (i + 1) +
        ' bgImage=' + s.backgroundImage +
        ' flex=' + s.flexGrow + '/' + s.flexShrink + '/' + s.flexBasis +
        ' content=' + (cs ? (cs.display + ',' + cs.visibility + ',' + cs.opacity) : 'missing') +
        ' ' + bgState +
        ' ' + topState +
        ' point=' + cx + ',' + cy
      );
    });

    host.textContent = lines.join('\n');
    document.body.appendChild(host);
  }

  function initPanels(root) {
    var panels = Array.prototype.slice.call(root.querySelectorAll('.laville-panel'));
    var overlayText = root.querySelector('.laville-top-overlay__text');
    var idleOverlayText = root.dataset.overlayIdleText || '';
    if (!panels.length) return;

    function updateOverlay(panel) {
      if (!overlayText) return;
      if (!panel) {
        overlayText.textContent = idleOverlayText;
        overlayText.style.display = idleOverlayText ? 'block' : 'none';
        return;
      }
      overlayText.style.display = 'block';
      overlayText.textContent = panel.dataset.overlayText || '';
    }

    function setActive(panel) {
      panels.forEach(function (p) {
        p.classList.toggle('is-active', p === panel);
      });
      updateOverlay(panel);
    }

    function clearActive() {
      panels.forEach(function (p) {
        p.classList.remove('is-active');
      });
      updateOverlay(null);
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
        clearActive();
      }
    });

    if (window.matchMedia('(max-width: 980px)').matches) {
      setActive(panels[0]);
    } else {
      updateOverlay(null);
    }

    if (root.dataset.debug === '1') {
      renderDebug(root, panels);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.laville-panels').forEach(initPanels);
  });
})();
