(() => {
  if (window.invitationResponsiveReady) return;
  window.invitationResponsiveReady = true;
  const isPhoto = value => {
    if (!value || /^(data:|blob:)/i.test(value)) return false;
    try {
      const url = new URL(value, location.href);
      if (/(?:^|\/)(uploads|storage|media)\//.test(url.pathname)) return true;
      return /^https?:$/.test(url.protocol) && url.origin !== location.origin
        && !/^(localhost|127\.0\.0\.1|\[::1\])$/.test(url.hostname)
        && !/(?:^|\.)(indoinvite\.com|our-wedding\.link|akaddigitech\.id)$/.test(url.hostname);
    } catch { return false; }
  };
  const set = (node, property, value) => {
    if (node.style.getPropertyValue(property) !== value || node.style.getPropertyPriority(property) !== 'important') {
      node.style.setProperty(property, value, 'important');
    }
  };
  const fitImage = image => {
    if (document.body.dataset.sourceProvider === 'adat' && image.closest('.adat-invitation')) return;
    if (!isPhoto(image.currentSrc || image.getAttribute('src'))) return;
    image.dataset.invitationPhoto = 'full';
    set(image, 'object-fit', 'contain');
    set(image, 'object-position', 'center');
    set(image, 'border-radius', '0px');
    set(image, 'clip-path', 'none');
    set(image, 'mask', 'none');
    set(image, '-webkit-mask', 'none');
    const rect = image.getBoundingClientRect();
    for (let parent = image.parentElement, depth = 0; parent && depth < 3; parent = parent.parentElement, depth++) {
      const box = parent.getBoundingClientRect();
      const style = getComputedStyle(parent);
      const photoFrame = parent.matches('.builder-photo-frame');
      if (!box.width || !photoFrame && (box.width > rect.width * 1.25 || box.height > rect.height * 1.3)) break;
      if (style.clipPath !== 'none' || style.maskImage !== 'none' || parseFloat(style.borderTopLeftRadius) > 0) {
        parent.dataset.invitationPhotoFrame = '';
        set(parent, 'border-radius', '0px');
        set(parent, 'clip-path', 'none');
        set(parent, 'mask', 'none');
        set(parent, '-webkit-mask', 'none');
      }
    }
  };
  const visible = node => {
    for (let parent = node; parent; parent = parent.parentElement) {
      const style = getComputedStyle(parent);
      if (style.display === 'none' || style.visibility === 'hidden') return false;
    }
    return node.getBoundingClientRect().width > 0;
  };
  const alignText = () => {
    if (!document.body.hasAttribute('data-source-provider')) return;
    document.querySelectorAll('h1,h2,h3,p').forEach(node => {
      if (!visible(node) || node.closest('.splide-menu,.splide__list,.owl-stage,.swiper-wrapper,.animasi-ucapan,[data-ow-scroll]')) return;
      const style = getComputedStyle(node);
      const rect = node.getBoundingClientRect();
      if ((rect.left < -1 || rect.right > innerWidth + 1) && ['static', 'relative'].includes(style.position)) {
        const widget = node.closest('.widget-block');
        if (widget && getComputedStyle(widget).position === 'absolute') {
          set(widget, 'box-sizing', 'border-box');
          set(widget, 'left', '0px');
          set(widget, 'width', '100%');
          set(widget, 'max-width', '100%');
        }
        node.dataset.invitationTextFit = '';
        set(node, 'margin-left', 'auto');
        set(node, 'margin-right', 'auto');
        set(node, 'max-width', '100%');
        set(node, 'display', 'block');
        set(node, 'width', '100%');
      }
    });
  };
  const fit = () => {
    document.querySelectorAll('img').forEach(fitImage);
    const backgrounds = document.body.dataset.sourcePersonalized === '1'
      ? document.querySelectorAll('*')
      : document.querySelectorAll('[style*="background"],body[data-source-provider] .elementor-element,body[data-source-provider] [data-source-cover]');
    backgrounds.forEach(node => {
      const urls = [...getComputedStyle(node).backgroundImage.matchAll(/url\(["']?(.*?)["']?\)/g)].map(match => match[1]);
      if (urls.some(isPhoto)) {
        node.dataset.invitationBackgroundPhoto = 'full';
        set(node, 'background-size', 'contain');
        set(node, 'background-position', 'center');
        set(node, 'background-repeat', 'no-repeat');
        set(node, 'border-radius', '0px');
        set(node, 'clip-path', 'none');
        set(node, 'mask', 'none');
        set(node, '-webkit-mask', 'none');
      }
    });
    alignText();
  };
  let pending = false;
  const schedule = () => {
    if (pending) return;
    pending = true;
    requestAnimationFrame(() => { pending = false; fit(); });
  };
  const start = () => {
    fit();
    document.fonts?.ready.then(schedule);
    window.addEventListener('resize', schedule, {passive:true});
    document.addEventListener('load', event => { if (event.target instanceof HTMLImageElement) schedule(); }, true);
    const observer = new MutationObserver(schedule);
    observer.observe(document.body, {childList:true,subtree:true,attributes:true,attributeFilter:['src']});
    const opening = new MutationObserver(schedule);
    opening.observe(document.documentElement, {attributes:true,attributeFilter:['class']});
    window.addEventListener('pagehide', () => { observer.disconnect(); opening.disconnect(); }, {once:true});
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
  else start();
})();
