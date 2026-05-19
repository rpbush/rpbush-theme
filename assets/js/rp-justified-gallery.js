(function () {
  const TARGET_ROW_HEIGHT = 260;
  const ROW_GAP = 8;

  function layoutGallery(gallery) {
    const figures = Array.from(gallery.querySelectorAll(':scope > figure.wp-block-image'));
    if (figures.length === 0) return;

    // Wait until all images report natural dimensions
    const imgs = figures.map(f => f.querySelector('img'));
    if (imgs.some(img => !img || !img.complete || !img.naturalWidth)) {
      Promise.all(imgs.map(img => img.complete && img.naturalWidth
        ? Promise.resolve()
        : new Promise(res => { img.addEventListener('load', res, { once: true }); img.addEventListener('error', res, { once: true }); })
      )).then(() => layoutGallery(gallery));
      return;
    }

    const aspects = imgs.map(img => img.naturalWidth / img.naturalHeight);
    const containerWidth = gallery.clientWidth;

    // Greedy row packing
    let row = [];
    let rowAspectSum = 0;
    function flush(isLastRow) {
      if (row.length === 0) return;
      const gapsTotal = ROW_GAP * (row.length - 1);
      const availableWidth = containerWidth - gapsTotal;
      let rowHeight = isLastRow
        ? Math.min(TARGET_ROW_HEIGHT, availableWidth / rowAspectSum)
        : availableWidth / rowAspectSum;
      // Don't let a single tall portrait become absurdly tall on its own last row
      if (isLastRow && rowHeight > TARGET_ROW_HEIGHT * 1.5) rowHeight = TARGET_ROW_HEIGHT;

      row.forEach(idx => {
        const w = aspects[idx] * rowHeight;
        const fig = figures[idx];
        fig.style.flex = `0 0 ${w}px`;
        fig.style.width = `${w}px`;
        fig.style.maxWidth = 'none';
        fig.style.margin = '0';
        const img = imgs[idx];
        img.style.width = `${w}px`;
        img.style.height = `${rowHeight}px`;
        img.style.display = 'block';
        img.style.objectFit = 'cover'; // safety against subpixel rounding; no real crop expected
      });
      row = [];
      rowAspectSum = 0;
    }

    aspects.forEach((a, i) => {
      row.push(i);
      rowAspectSum += a;
      // Close row when we have enough images to fit at target height OR below
      const gapsTotal = ROW_GAP * (row.length - 1);
      const trialHeight = (containerWidth - gapsTotal) / rowAspectSum;
      if (trialHeight <= TARGET_ROW_HEIGHT) flush(false);
    });
    flush(true);
  }

  function layoutAll() {
    document.querySelectorAll('.rp-visit-gallery').forEach(layoutGallery);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', layoutAll);
  } else {
    layoutAll();
  }

  // Re-layout on resize, debounced
  let resizeTimer;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(layoutAll, 150);
  });
})();
