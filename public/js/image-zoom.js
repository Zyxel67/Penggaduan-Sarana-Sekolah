(function () {
  function openImage(image) {
    var overlay = document.createElement('div');
    var enlarged = document.createElement('img');
    var previousOverflow = document.body.style.overflow;

    overlay.className = 'image-zoom-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Foto bukti diperbesar');
    overlay.setAttribute('tabindex', '-1');
    enlarged.src = image.src;
    enlarged.alt = image.alt;
    overlay.appendChild(enlarged);
    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
    overlay.focus();

    function close() {
      if (!overlay.parentNode) {
        return;
      }
      overlay.parentNode.removeChild(overlay);
      document.body.style.overflow = previousOverflow;
      image.focus();
      document.removeEventListener('keydown', onKeyDown);
    }

    function onKeyDown(event) {
      if (event.key === 'Escape') {
        close();
      }
    }

    overlay.addEventListener('click', close);
    document.addEventListener('keydown', onKeyDown);
  }

  document.addEventListener('click', function (event) {
    var image = event.target.closest('.js-image-zoom');
    if (image) {
      openImage(image);
    }
  });

  document.addEventListener('keydown', function (event) {
    var image = event.target && event.target.closest
      ? event.target.closest('.js-image-zoom')
      : null;
    if (image && (event.key === 'Enter' || event.key === ' ')) {
      event.preventDefault();
      openImage(image);
    }
  });
}());
