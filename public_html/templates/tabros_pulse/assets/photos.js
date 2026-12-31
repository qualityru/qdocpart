(() => {
  const panel = document.getElementById('pulse-photos');
  const title = panel.querySelector('h2');
  const status = panel.querySelector('.pulse-photo-status');
  const gallery = panel.querySelector('.pulse-photo-gallery');
  const modal = UIkit.modal(panel);
  let request;

  window.pulsePhotoLink = (brand, article) => {
    const link = document.createElement('a');
    link.href = '#pulse-photos';
    link.title = 'Фотографии товара';
    link.setAttribute('aria-label', 'Фотографии ' + brand + ' ' + article);
    link.dataset.brand = brand;
    link.dataset.code = article;
    link.innerHTML = '<span><i class="fa fa-camera" aria-hidden="true"></i></span>';
    return link.outerHTML;
  };

  function reset() {
    request?.abort();
    request = null;
    gallery.replaceChildren();
    status.hidden = false;
  }

  panel.addEventListener('hidden', event => {
    if (event.target === panel) reset();
  });

  function showImages(images) {
    const slider = document.createElement('div');
    slider.className = 'uk-position-relative';
    const list = document.createElement('ul');
    list.className = 'uk-slideshow-items';
    slider.append(list);
    for (const url of images) {
      const item = document.createElement('li');
      const photo = document.createElement('img');
      photo.alt = title.textContent;
      photo.referrerPolicy = 'no-referrer';
      photo.onerror = () => {
        item.textContent = 'Не удалось загрузить фото';
        item.classList.add('uk-flex', 'uk-flex-center', 'uk-flex-middle');
      };
      photo.src = url;
      item.append(photo);
      list.append(item);
    }
    gallery.append(slider);
    status.hidden = true;
    if (images.length === 1) {
      list.firstElementChild.classList.add('uk-active');
      return;
    }
    const counter = document.createElement('div');
    counter.className = 'uk-text-center uk-margin-small-top';
    counter.setAttribute('aria-live', 'polite');
    gallery.append(counter);
    for (const [direction, caption, position] of [
      ['previous', 'Предыдущее фото', 'left'], ['next', 'Следующее фото', 'right']
    ]) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'uk-icon-button uk-position-center-' + position;
      button.setAttribute('aria-label', caption);
      button.setAttribute('uk-slideshow-item', direction);
      button.setAttribute('uk-icon', 'chevron-' + position);
      slider.append(button);
    }
    const slideshow = UIkit.slideshow(slider, {animation: 'slide', autoplay: false});
    const update = () => { counter.textContent = (slideshow.index + 1) + ' / ' + images.length; };
    slider.addEventListener('itemshown', update);
    update();
  }

  document.addEventListener('click', async event => {
    const link = event.target.closest('a[href="#pulse-photos"]');
    if (!link) return;
    event.preventDefault();
    reset();
    const {brand, code} = link.dataset;
    title.textContent = brand + ' · ' + code;
    status.innerHTML = '<span uk-spinner></span>';
    modal.show();
    const current = request = new AbortController();
    try {
      const params = new URLSearchParams({brand, code});
      const response = await fetch('/api/PartsIndex/images.php?' + params, {signal: current.signal});
      if (!response.ok) throw new Error();
      const {images} = await response.json();
      if (request !== current) return;
      if (images.length) showImages(images);
      else status.textContent = 'Для этого артикула пока нет фотографий';
    } catch {
      if (request === current) status.textContent = 'Не удалось получить фотографии. Попробуйте позже.';
    }
  });
})();
