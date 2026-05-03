(function () {
  function initPanels(root) {
    var layers = Array.prototype.slice.call(root.querySelectorAll('.laville-main__bg'));
    var links = Array.prototype.slice.call(root.querySelectorAll('.laville-link'));
    var linksWrap = root.querySelector('.laville-links');
    var mask = root.querySelector('.laville-main__mask');
    var initialBg = root.dataset.initialBg || '';
    var autoplayInitialDelay = parseInt(root.dataset.autoplayInitialDelay || '5000', 10);
    var autoplaySectionPause = parseInt(root.dataset.autoplaySectionPause || '5000', 10);
    var initialReturnDelay = parseInt(root.dataset.initialReturnDelay || '10000', 10);
    var idleBg = root.dataset.idleBg || '';
    var idleBgMaxWidth = root.dataset.idleBgMaxWidth || '';
    var idleBgWidthSource = root.dataset.idleBgWidthSource || 'max-width';
    var sectionIdleDelay = 5000;
    if (layers.length < 2 || !links.length) return;

    var activeIndex = -1;
    var activeLayerIndex = 0;
    var currentState = 'initial';
    var sectionIdleTimer = null;
    var initialReturnTimer = null;
    var autoplayTimer = null;
    var autoplayStarted = false;
    var autoplayStoppedByUser = false;

    if (isNaN(initialReturnDelay) || initialReturnDelay < 1000) {
      initialReturnDelay = 10000;
    }

    if (isNaN(autoplayInitialDelay) || autoplayInitialDelay < 1000) {
      autoplayInitialDelay = 5000;
    }

    if (isNaN(autoplaySectionPause) || autoplaySectionPause < 1000) {
      autoplaySectionPause = 5000;
    }

    sectionIdleDelay = autoplaySectionPause;

    if (!initialBg) {
      initialBg = idleBg;
    }

    if (!idleBg) {
      idleBg = initialBg;
    }

    function isMobileViewport() {
      return window.matchMedia('(max-width: 980px)').matches;
    }

    function clearSectionIdleTimer() {
      if (sectionIdleTimer) {
        window.clearTimeout(sectionIdleTimer);
        sectionIdleTimer = null;
      }
    }

    function clearInitialReturnTimer() {
      if (initialReturnTimer) {
        window.clearTimeout(initialReturnTimer);
        initialReturnTimer = null;
      }
    }

    function clearAllTimers() {
      clearSectionIdleTimer();
      clearInitialReturnTimer();
      clearAutoplayTimer();
    }

    function clearAutoplayTimer() {
      if (autoplayTimer) {
        window.clearTimeout(autoplayTimer);
        autoplayTimer = null;
      }
    }

    function stopAutoplay() {
      autoplayStoppedByUser = true;
      clearAutoplayTimer();
    }

    function scheduleSectionIdle() {
      clearSectionIdleTimer();
      clearInitialReturnTimer();

      sectionIdleTimer = window.setTimeout(function () {
        applyIdle();
      }, sectionIdleDelay);
    }

    function scheduleInitialReturn() {
      clearInitialReturnTimer();

      if (!initialBg || initialBg === idleBg) {
        return;
      }

      initialReturnTimer = window.setTimeout(function () {
        applyInitial();
      }, initialReturnDelay);
    }

    function runAutoplayStep(index) {
      if (autoplayStoppedByUser) {
        return;
      }

      if (index >= links.length) {
        applyIdle({
          suppressInitialReturn: true,
          source: 'autoplay'
        });

        autoplayTimer = window.setTimeout(function () {
          runAutoplayStep(0);
        }, autoplaySectionPause);
        return;
      }

      applyBg(index, {
        suppressSectionIdle: true,
        source: 'autoplay'
      });

      autoplayTimer = window.setTimeout(function () {
        runAutoplayStep(index + 1);
      }, autoplaySectionPause);
    }

    function startAutoplay() {
      if (autoplayStarted || autoplayStoppedByUser) {
        return;
      }

      autoplayStarted = true;
      clearAutoplayTimer();
      autoplayTimer = window.setTimeout(function () {
        runAutoplayStep(0);
      }, autoplayInitialDelay);
    }

    function setLayerImage(layer, image, sizeConfig) {
      layer.style.backgroundImage = image ? 'url("' + image.replace(/"/g, '\\"') + '")' : 'none';

      if (
        image &&
        sizeConfig &&
        typeof sizeConfig === 'object' &&
        sizeConfig.width &&
        sizeConfig.height
      ) {
        layer.style.backgroundSize = sizeConfig.width + ' ' + sizeConfig.height;
      } else if (image && sizeConfig) {
        layer.style.backgroundSize = 'min(100%, ' + sizeConfig + ') auto';
      } else {
        layer.style.backgroundSize = 'cover';
      }
    }

    function getIdleSizeConfig() {
      if (idleBgWidthSource === 'overlay' && mask) {
        var maskRect = mask.getBoundingClientRect();
        if (maskRect.width > 0 && maskRect.height > 0) {
          return {
            width: Math.round(maskRect.width) + 'px',
            height: Math.round(maskRect.height) + 'px'
          };
        }
      }

      return idleBgMaxWidth;
    }

    function transitionToImage(image, sizeConfig, nextState) {
      var currentLayer = layers[activeLayerIndex];
      var nextLayerIndex = activeLayerIndex === 0 ? 1 : 0;
      var nextLayer = layers[nextLayerIndex];

      setLayerImage(nextLayer, image, sizeConfig);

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
      currentState = nextState;
    }

    function applyBg(index, options) {
      var item = links[index];
      if (!item) return;

      options = options || {};
      var image = item.dataset.bg || '';
      var maxWidth = item.dataset.bgMaxWidth || '';

      clearSectionIdleTimer();
      clearInitialReturnTimer();

      if (options.source !== 'autoplay') {
        stopAutoplay();
      }

      links.forEach(function (link, i) {
        link.classList.toggle('is-active', i === index);
      });

      transitionToImage(image, maxWidth, 'section');
      activeIndex = index;

      if (!options.suppressSectionIdle) {
        scheduleSectionIdle();
      }
    }

    function applyIdle(options) {
      options = options || {};

      clearSectionIdleTimer();
      clearInitialReturnTimer();

      if (options.source !== 'autoplay') {
        clearAutoplayTimer();
      }

      links.forEach(function (link) {
        link.classList.remove('is-active');
      });

      transitionToImage(idleBg, getIdleSizeConfig(), 'idle');
      activeIndex = -1;

      if (!options.suppressInitialReturn) {
        scheduleInitialReturn();
      }
    }

    function applyInitial() {
      clearAllTimers();

      links.forEach(function (link) {
        link.classList.remove('is-active');
      });

      transitionToImage(initialBg, getIdleSizeConfig(), 'initial');
      activeIndex = -1;
    }

    function handleUserInteraction() {
      stopAutoplay();
    }

    links.forEach(function (item, index) {
      item.addEventListener('mouseenter', function () {
        handleUserInteraction();
        if (window.matchMedia('(min-width: 981px)').matches) {
          applyBg(index);
        }
      });

      item.addEventListener('focus', function () {
        handleUserInteraction();
        applyBg(index);
      });

      item.addEventListener('click', function (e) {
        handleUserInteraction();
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
          handleUserInteraction();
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

    setLayerImage(layers[0], initialBg, getIdleSizeConfig());
    layers[0].classList.add('is-active');
    layers[1].classList.remove('is-active');
    links.forEach(function (link) {
      link.classList.remove('is-active');
    });
    activeIndex = -1;
    activeLayerIndex = 0;
    currentState = 'initial';
    startAutoplay();

    window.addEventListener('resize', function () {
      if (activeIndex === -1) {
        if (currentState === 'initial') {
          setLayerImage(layers[activeLayerIndex], initialBg, getIdleSizeConfig());
        } else if (currentState === 'idle') {
          setLayerImage(layers[activeLayerIndex], idleBg, getIdleSizeConfig());
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.laville-panels').forEach(initPanels);
  });
})();
