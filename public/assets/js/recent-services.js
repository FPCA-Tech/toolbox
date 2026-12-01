// ==========================================
// 1. UTILITY & DATETIME METHODS
// ==========================================
const parseLocalDate = (dateStr) =>
  dateStr ? new Date(dateStr.replace(/-/g, '/')) : null;

const formatUpcomingDate = (dateObj) => {
  if (!dateObj) return '';
  return (
    dateObj.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) +
    ' @ ' +
    dateObj.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })
  );
};

// Sorts values so any entries in `priorityOrder` appear first (in that order),
// followed by everything else alphabetically.
const sortWithPriority = (values, priorityOrder) =>
  values.sort((a, b) => {
    const indexA = priorityOrder.indexOf(a);
    const indexB = priorityOrder.indexOf(b);
    if (indexA !== -1 && indexB !== -1) return indexA - indexB;
    if (indexA !== -1) return -1;
    if (indexB !== -1) return 1;
    return a.localeCompare(b);
  });

const escapeHtml = (str) =>
  String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

// ==========================================
// 2. GALLERY ENGINE
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
  const contentContainer = document.getElementById('video-grid-wrapper');
  const gridElement = document.getElementById('video-grid-element');
  const preacherSelect = document.getElementById('preacherFilter');
  const worshipTypeSelect = document.getElementById('worshipTypeFilter');
  const upcomingToggle = document.getElementById('upcomingToggle');
  const noResultsMsg = document.getElementById('no-results-msg');
  const sentinel = document.getElementById('infinite-scroll-sentinel');

  const ITEMS_PER_PAGE = 12;
  const PREACHER_ORDER = [
    'Rev. Stephanie Anthony',
    'Rev. Taylor Hall',
    'Rev. Dr. Kathryn Foster',
  ];
  const WORSHIP_TYPE_ORDER = [
    'Contemporary',
    'Traditional',
    'Special',
    'Arabic',
  ];

  // Pre-parse preacher lists and scheduled timestamps once upfront
  const parsedSermons = allSermons.map((sermon) => {
    const scheduledDate = parseLocalDate(sermon.scheduledStart);
    const preachers = sermon.preacher
      ? sermon.preacher.split(',').map((p) => p.trim()).filter(Boolean)
      : [];
    return {
      ...sermon,
      preachers,
      scheduledDate,
      scheduledMs: scheduledDate ? scheduledDate.getTime() : 0,
      isUpcomingFlag: Number(sermon.isUpcoming) === 1,
    };
  });

  let currentRenderedCount = 0;
  let filteredSermons = [];
  let lastPostedHeight = 0;

  const sendHeightToParent = () => {
    if (!contentContainer) return;
    const height = contentContainer.offsetHeight;
    if (height === lastPostedHeight) return;
    lastPostedHeight = height;
    parent.postMessage({ type: 'resize-iframe', height }, '*');
  };

  // Populate filter dropdowns in a single DocumentFragment per select
  const populateFilterOptions = (selectEl, extractValues, priorityOrder) => {
    const values = new Set();
    for (const sermon of parsedSermons) {
      for (const v of extractValues(sermon)) {
        values.add(v);
      }
    }

    const frag = document.createDocumentFragment();
    for (const value of sortWithPriority(Array.from(values), priorityOrder)) {
      const opt = document.createElement('option');
      opt.value = value;
      opt.textContent = value;
      frag.appendChild(opt);
    }
    selectEl.appendChild(frag);
  };

  populateFilterOptions(preacherSelect, (s) => s.preachers, PREACHER_ORDER);
  populateFilterOptions(
    worshipTypeSelect,
    (s) => (s.worshipType ? [s.worshipType] : []),
    WORSHIP_TYPE_ORDER,
  );

  const isUpcomingAt = (video, nowMs) =>
    video.isUpcomingFlag && video.scheduledMs > nowMs;

  const buildCardHTML = (video, nowMs) => {
    const safeTitle = escapeHtml(video.title);
    const safeVideoId = encodeURIComponent(video.video_id || '');
    const safeThumb = escapeHtml(video.thumbnail);
    const upcomingHTML = isUpcomingAt(video, nowMs)
      ? `<li class="video-upcoming">Upcoming: ${escapeHtml(formatUpcomingDate(video.scheduledDate))}</li>`
      : '';

    const preacherHTML = video.preachers.length
      ? `<li class="video-preacher">${video.preachers.map((p) => `<span>${escapeHtml(p)}</span>`).join('')}</li>`
      : '';

    const worshipTypeHTML = video.worshipType
      ? `<li class="video-worship-type">${escapeHtml(video.worshipType)}</li>`
      : '';

    return `
      <a href="https://www.youtube.com/watch?v=${safeVideoId}" target="_blank" rel="noopener">
        <div class="video-card">
          <div class="thumbnail-wrapper">
            <img src="${safeThumb}" alt="${safeTitle}" loading="lazy">
          </div>
          <div class="video-info">
            <h2 class="video-title">${safeTitle}</h2>
            <ul class="video-meta-details">
              ${upcomingHTML}
              ${preacherHTML}
              ${worshipTypeHTML}
            </ul>
          </div>
        </div>
      </a>
    `;
  };

  const renderNextBatch = () => {
    const nextBatch = filteredSermons.slice(
      currentRenderedCount,
      currentRenderedCount + ITEMS_PER_PAGE,
    );
    if (nextBatch.length === 0) return;

    const nowMs = Date.now();
    const cardsHTML = nextBatch.map((v) => buildCardHTML(v, nowMs)).join('');
    gridElement.insertAdjacentHTML('beforeend', cardsHTML);

    currentRenderedCount += nextBatch.length;
    sendHeightToParent();
  };

  const handleFilterChange = () => {
    const selectedPreacher = preacherSelect.value;
    const selectedWorshipType = worshipTypeSelect.value;
    const showUpcoming = upcomingToggle.checked;
    const nowMs = Date.now();

    gridElement.querySelectorAll('a').forEach((el) => el.remove());
    currentRenderedCount = 0;

    filteredSermons = parsedSermons.filter((sermon) => {
      if (!showUpcoming && isUpcomingAt(sermon, nowMs)) return false;
      if (selectedPreacher !== 'all' && !sermon.preachers.includes(selectedPreacher)) {
        return false;
      }
      if (selectedWorshipType !== 'all' && sermon.worshipType !== selectedWorshipType) {
        return false;
      }
      return true;
    });

    noResultsMsg.style.display = filteredSermons.length === 0 ? 'block' : 'none';
    renderNextBatch();
  };

  preacherSelect.addEventListener('change', handleFilterChange);
  worshipTypeSelect.addEventListener('change', handleFilterChange);
  upcomingToggle.addEventListener('change', handleFilterChange);

  handleFilterChange();

  const intersectionObserver = new IntersectionObserver(
    (entries) => {
      if (entries[0].isIntersecting) renderNextBatch();
    },
    { rootMargin: '150px' },
  );
  intersectionObserver.observe(sentinel);

  // Use ResizeObserver to track layout/image height changes without leaking per-image listeners
  if (typeof ResizeObserver !== 'undefined' && contentContainer) {
    new ResizeObserver(sendHeightToParent).observe(contentContainer);
  } else {
    window.addEventListener('resize', sendHeightToParent);
  }
});
