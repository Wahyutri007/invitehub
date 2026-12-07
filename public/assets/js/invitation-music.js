(() => {
  const root = document.querySelector('[data-invitation-music]');
  if (!root) return;
  const status = root.querySelector('[data-music-status]');
  const tabs = [...root.querySelectorAll('[data-music-tab]')];
  const playerBox = root.querySelector('[data-online-player]');
  const player = playerBox?.querySelector('audio');
  let hls, hlsPromise, searchAbort, previewAbort, searchVersion = 0, previewVersion = 0;
  let currentPage = 1, currentTerm = '';
  const message = (text, error = false) => {
    if (!status) return;
    status.textContent = text;
    status.dataset.error = String(error);
  };
  const stopPreview = () => {
    previewVersion++;
    previewAbort?.abort();
    hls?.destroy(); hls = null;
    if (player) { player.pause(); player.removeAttribute('src'); player.load(); }
  };
  const showTab = (tab, focus = false) => {
    stopPreview();
    root.querySelectorAll('audio').forEach(audio => audio.pause());
    tabs.forEach(button => {
      const selected = button === tab;
      button.setAttribute('aria-selected', String(selected));
      button.tabIndex = selected ? 0 : -1;
    });
    root.querySelectorAll('[data-music-panel]').forEach(panel => { panel.hidden = panel.dataset.musicPanel !== tab.dataset.musicTab; });
    message('');
    if (focus) tab.focus();
  };
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => showTab(tab));
    tab.addEventListener('keydown', event => {
      const next = event.key === 'ArrowRight' ? (index + 1) % tabs.length : event.key === 'ArrowLeft' ? (index + tabs.length - 1) % tabs.length : event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : -1;
      if (next >= 0) { event.preventDefault(); showTab(tabs[next], true); }
    });
  });
  root.addEventListener('play', event => {
    root.querySelectorAll('audio').forEach(audio => { if (audio !== event.target) audio.pause(); });
  }, true);
  const savedSearch = root.querySelector('[data-saved-search]');
  savedSearch?.addEventListener('input', () => {
    let visible = 0;
    root.querySelectorAll('[data-saved-track]').forEach(track => {
      track.hidden = !track.dataset.title.includes(savedSearch.value.toLocaleLowerCase().trim());
      if (!track.hidden) visible++;
      else track.querySelector('audio')?.pause();
    });
    root.querySelector('[data-saved-empty]').hidden = visible > 0;
  });
  const upload = root.querySelector('[data-music-upload]');
  const syncUpload = () => {
    if (upload) upload.querySelector('[name="music_file"]').required = !upload.querySelector('[name="music_url"]').value.trim();
  };
  upload?.querySelector('[data-music-url]')?.addEventListener('input', syncUpload);
  syncUpload();
  root.addEventListener('submit', event => {
    if (event.target.matches('[data-online-search]')) return;
    stopPreview();
    event.target.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = true; button.textContent = 'Menyimpan…'; });
    message('Menyimpan pilihan musik. Tunggu sebentar.');
  });
  const request = async (url, options = {}) => {
    const response = await fetch(url, {...options, credentials: 'same-origin', headers: {Accept: 'application/json', ...options.headers}});
    let data;
    try { data = await response.json(); }
    catch { throw new Error('Pilihan musik belum dapat dimuat. Refresh halaman dan coba lagi.'); }
    if (!response.ok) throw new Error(data.message || 'Pilihan musik belum dapat dimuat. Coba lagi.');
    return data;
  };
  const loadHls = () => {
    if (window.Hls) return Promise.resolve(window.Hls);
    if (!hlsPromise) hlsPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script'); script.src = root.dataset.hlsUrl;
      script.onload = () => resolve(window.Hls);
      script.onerror = () => { hlsPromise = null; script.remove(); reject(new Error('Pemutar contoh musik belum dapat dimuat. Coba lagi.')); };
      document.head.append(script);
    });
    return hlsPromise;
  };
  const preview = async (track, button) => {
    stopPreview();
    const version = previewVersion;
    previewAbort = new AbortController();
    button.disabled = true;
    message('Menyiapkan contoh musik…');
    try {
      const body = new URLSearchParams({wedding_id: root.dataset.weddingId, action: 'preview', track_id: track.id, csrf_token: root.querySelector('[name="csrf_token"]').value});
      const data = await request(root.dataset.catalogUrl, {method: 'POST', body, signal: previewAbort.signal});
      if (version !== previewVersion) return;
      playerBox.hidden = false;
      root.querySelector('[data-preview-title]').textContent = track.title;
      const play = () => player.play().catch(() => message('Tekan tombol putar untuk mendengarkan contoh musik.'));
      if (player.canPlayType('application/vnd.apple.mpegurl')) { player.src = data.url; await play(); }
      else {
        const Hls = await loadHls();
        if (version !== previewVersion) return;
        if (!Hls?.isSupported()) throw new Error('Browser ini belum mendukung contoh musik online. Coba browser terbaru.');
        hls = new Hls({enableWorker: false});
        hls.on(Hls.Events.MANIFEST_PARSED, play);
        hls.on(Hls.Events.ERROR, (_, detail) => { if (detail.fatal) { message('Contoh musik belum dapat diputar. Coba lagi.', true); hls?.destroy(); hls = null; } });
        hls.attachMedia(player); hls.loadSource(data.url);
      }
      message('Contoh musik siap didengarkan.');
    } catch (error) { if (error.name !== 'AbortError') message(error.message, true); }
    finally { button.disabled = false; }
  };
  const searchForm = root.querySelector('[data-online-search]');
  const search = async (page = 1) => {
    const version = ++searchVersion;
    searchAbort?.abort(); searchAbort = new AbortController();
    stopPreview();
    if (page === 1) currentTerm = searchForm.elements.q.value.trim();
    const results = root.querySelector('[data-online-results]');
    results.setAttribute('aria-busy', 'true');
    message('Mencari musik…');
    try {
      const url = new URL(root.dataset.catalogUrl, location.href);
      url.search = new URLSearchParams({wedding_id: root.dataset.weddingId, q: currentTerm, page: String(page)});
      const data = await request(url, {signal: searchAbort.signal});
      if (version !== searchVersion) return;
      results.replaceChildren();
      for (const track of data.tracks) {
        const item = root.querySelector('[data-online-track]').content.cloneNode(true);
        item.querySelector('[data-track-title]').textContent = track.title;
        item.querySelector('[data-track-artist]').textContent = track.artist;
        item.querySelector('[name="track_id"]').value = track.id;
        const button = item.querySelector('[data-track-preview]');
        button.addEventListener('click', () => preview(track, button));
        item.querySelector('form').hidden = !track.selectable;
        item.querySelector('[data-track-restriction]').hidden = track.selectable;
        results.append(item);
      }
      currentPage = data.page;
      root.querySelector('[data-catalog-page="previous"]').hidden = currentPage <= 1;
      root.querySelector('[data-catalog-page="next"]').hidden = !data.has_more;
      message(data.tracks.length ? 'Pilih Dengarkan untuk mencoba lagunya.' : 'Belum ada lagu yang cocok. Coba kata lain.');
    } catch (error) { if (error.name !== 'AbortError') message(error.message, true); }
    finally { if (version === searchVersion) results.removeAttribute('aria-busy'); }
  };
  searchForm?.addEventListener('submit', event => { event.preventDefault(); search(1); });
  root.querySelectorAll('[data-catalog-page]').forEach(button => button.addEventListener('click', () => search(currentPage + (button.dataset.catalogPage === 'next' ? 1 : -1))));
  window.addEventListener('pagehide', () => { stopPreview(); searchAbort?.abort(); }, {once: true});
})();
