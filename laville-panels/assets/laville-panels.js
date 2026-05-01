(function () {
  function initPanels(root) {
    var layers = Array.prototype.slice.call(root.querySelectorAll('.laville-main__bg'));
    var links = Array.prototype.slice.call(root.querySelectorAll('.laville-link'));
    var linksWrap = root.querySelector('.laville-links');
    var idleBg = root.dataset.idleBg || '';
    if (layers.length < 2 || !links.length) return;

    var activeIndex = -1;
    var activeLayerIndex = 0;

    function setLayerImage(layer, image) {
      layer.style.backgroundImage = image ? 'url("' + image.replace(/"/g, '\\"') + '")' : 'none';
    }

    function applyBg(index) {
      var item = links[index];
      if (!item) return;

      var image = item.dataset.bg || '';
      var currentLayer = layers[activeLayerIndex];
      var nextLayerIndex = activeLayerIndex === 0 ? 1 : 0;
      var nextLayer = layers[nextLayerIndex];

      links.forEach(function (link, i) {
        link.classList.toggle('is-active', i === index);
      });

      setLayerImage(nextLayer, image);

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
    }

    function applyIdle() {
      var currentLayer = layers[activeLayerIndex];
      var nextLayerIndex = activeLayerIndex === 0 ? 1 : 0;
      var nextLayer = layers[nextLayerIndex];

      links.forEach(function (link) {
        link.classList.remove('is-active');
      });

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
      activeIndex = -1;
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

        var isMobile = window.matchMedia('(max-width: 980px)').matches;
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

    if (window.matchMedia('(max-width: 980px)').matches) {
      setLayerImage(layers[0], links[0].dataset.bg || idleBg);
      layers[0].classList.add('is-active');
      layers[1].classList.remove('is-active');
      links[0].classList.add('is-active');
      activeIndex = 0;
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
