(() => {
  const page = document.querySelector('.design-page');
  if (!page) return;
  page.classList.add('dc-enhanced');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const menuToggle = page.querySelector('.dc-nav-toggle');
  const menu = page.querySelector('.dc-site-menu');
  const closeMenu = () => {
    menu?.classList.remove('is-open');
    menuToggle?.setAttribute('aria-expanded', 'false');
    menuToggle?.setAttribute('aria-label', 'Buka menu navigasi');
  };
  menuToggle?.addEventListener('click', () => {
    const open = menu.classList.toggle('is-open');
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
  });
  page.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menu?.classList.contains('is-open')) {
      closeMenu();
      menuToggle.focus();
    }
  });
  document.addEventListener('click', event => {
    if (!event.target.closest('.dc-site-header')) closeMenu();
  });
  menu?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));

  page.querySelectorAll('[data-design-hero]').forEach(hero => {
    const slides = [...hero.querySelectorAll('[data-design-slide]')];
    const dots = [...hero.querySelectorAll('[data-design-dot]')];
    dots.forEach((dot, index) => dot.addEventListener('click', () => {
      slides.forEach((slide, slideIndex) => { slide.hidden = slideIndex !== index; });
      dots.forEach((item, dotIndex) => item.setAttribute('aria-pressed', String(dotIndex === index)));
    }));
  });

  page.querySelectorAll('.dc-shelf-wrap').forEach(shelf => {
    const track = shelf.querySelector('.dc-shelf-track');
    const previous = shelf.querySelector('[data-design-scroll="-1"]');
    const next = shelf.querySelector('[data-design-scroll="1"]');
    const updateArrows = () => {
      previous.hidden = track.scrollLeft < 3;
      next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 3;
    };
    shelf.querySelectorAll('[data-design-scroll]').forEach(button => {
      button.addEventListener('click', () => track.scrollBy({
        left: Number(button.dataset.designScroll) * track.clientWidth * 0.85,
        behavior: reduceMotion ? 'instant' : 'smooth',
      }));
    });
    track.addEventListener('scroll', updateArrows, { passive: true });
    new ResizeObserver(updateArrows).observe(track);
    updateArrows();
  });
  const selectedCategory = page.querySelector('.dc-category[aria-current]');
  if (selectedCategory) {
    const categoryRow = selectedCategory.parentElement;
    categoryRow.scrollLeft = Math.max(0, selectedCategory.offsetLeft - categoryRow.offsetLeft - 15);
  }
})();
