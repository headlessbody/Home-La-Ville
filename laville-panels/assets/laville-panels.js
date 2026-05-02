(function () {
  function initPanels(root) {
    var layers = Array.prototype.slice.call(root.querySelectorAll('.laville-main__bg'));
    var links = Array.prototype.slice.call(root.querySelectorAll('.laville-link'));
    var linksWrap = root.querySelector('.laville-links');
    var idleBg = root.dataset.idleBg || '';
    var mobileIdleDelay = 5000;
    if (layers.length < 2 || !links.length) return;

    var activeIndex = -1;
    var activeLayerIndex = 0;
    var mobileIdleTimer = null;

    function isMobileViewport() {
      return window.matchMedia('(max-width: 980px)').matches;
    }

    function clearMobileIdleTimer() {
      if (mobileIdleTimer) {
        window.clearTimeout(mobileIdleTimer);
        mobileIdleTimer = null;
      }
    }

    function scheduleMobileIdle() {
      clearMobileIdleTimer();

      if (!isMobileViewport()) {
        return;
      }

      mobileIdleTimer = window.setTimeout(function () {
        applyIdle(true);
      }, mobileIdleDelay);
    }

    function setLayerImage(layer, image, maxWidth) {
      layer.style.backgroundImage = image ? 'url("' + image.replace(/"/g, '\\"') + '")' : 'none';

      if (image && maxWidth) {
        layer.style.backgroundSize = 'min(100%, ' + maxWidth + ') auto';
      } else {
        layer.style.backgroundSize = 'cover';
      }
    }

    function applyBg(index) {
      var item = links[index];
      if (!item) return;

      var image = item.dataset.bg || '';
      var maxWidth = item.dataset.bgMaxWidth || '';
      var currentLayer = layers[activeLayerIndex];
      var nextLayerIndex = activeLayerIndex === 0 ? 1 : 0;
      var nextLayer = layers[nextLayerIndex];

      links.forEach(function (link, i) {
        link.classList.toggle('is-active', i === index);
      });

      setLayerImage(nextLayer, image, maxWidth);

      nextLayer.classList.add('is-entering');
      nextLayer.offsetHeight;
      currentLayer.classList.remove('is-active');
      currentLayer.classList.add('is-leaving');
      nextLayer.classList.add('is-active');

      window.setTimeout(function () {
        currentLayer.classList.remove('is-leaving');
        nextLayer.classList.remove('is-entering');
      }, 40);

      activeLayerIndex = nextLayerIndex;
      activeIndex = index;
      scheduleMobileIdle();
    }

    function applyIdle(preserveSelection) {
      clearMobileIdleTimer();

      var currentLayer = layers[activeLayerIndex];
      var nextLayerIndex = activeLayerIndex === 0 ? 1 : 0;
      var nextLayer = layers[nextLayerIndex];

      if (!preserveSelection) {
        links.forEach(function (link) {
          link.classList.remove('is-active');
        });
      }

      setLayerImage(nextLayer, idleBg);

      nextLayer.classList.add('is-entering');
      nextLayer.offsetHeight;
      currentLayer.classList.remove('is-active');
      currentLayer.classList.add('is-leaving');
      nextLayer.classList.add('is-active');

      window.setTimeout(function () {
        currentLayer.classList.remove('is-leaving');
        nextLayer.classList.remove('is-entering');
      }, 40);

      activeLayerIndex = nextLayerIndex;
      if (!preserveSelection) {
        activeIndex = -1;
      }
    }

    links.forEach(function (item, index) {
      item.addEventListener('mouseenter', function () {
        if (window.matchMedia('(min-width: 981px)').matches) {
          applyBg(index);
        }
      });

      item.addEventListener('focus', function () {
        applyBg(index);
      });

      item.addEventListener('click', function (e) {
        if (e.target && e.target.closest('.laville-link__button')) {
          return;
        }

        var isMobile = isMobileViewport();
        if (!isMobile) return;

        if (activeIndex !== index) {
          e.preventDefault();
          applyBg(index);
        }
      });

      item.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          applyBg(index);
        }
      });
    });

    if (linksWrap) {
      linksWrap.addEventListener('mouseleave', function () {
        if (window.matchMedia('(min-width: 981px)').matches) {
          applyIdle();
        }
      });
    }

    if (isMobileViewport()) {
      setLayerImage(layers[0], idleBg);
      layers[0].classList.add('is-active');
      layers[1].classList.remove('is-active');
      links.forEach(function (link) {
        link.classList.remove('is-active');
      });
      activeIndex = -1;
      activeLayerIndex = 0;
    } else {
      setLayerImage(layers[0], idleBg);
      layers[0].classList.add('is-active');
      layers[1].classList.remove('is-active');
      activeIndex = -1;
      activeLayerIndex = 0;
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.laville-panels').forEach(initPanels);
  });
})();
