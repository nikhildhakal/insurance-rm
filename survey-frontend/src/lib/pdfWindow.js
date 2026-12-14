// Shows a generated PDF in a tab that was opened synchronously on the user's
// click (so popup blockers allow it). Navigating that tab straight to a blob:
// URL leaves it blank in browsers that download PDFs instead of displaying
// them, so the tab gets a small page that embeds the PDF and always offers
// Print and Download.

export const escapeHtml = (value) =>
  String(value ?? '').replace(
    /[&<>"']/g,
    (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char],
  )

export const pdfFilename = (filename, fallback = 'document') => {
  const base = String(filename || fallback).trim().replace(/\.pdf$/i, '') || fallback
  return `${base}.pdf`
}

export const downloadPdfBlobUrl = (blobUrl, filename) => {
  const link = document.createElement('a')
  link.href = blobUrl
  link.download = pdfFilename(filename)
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
}

export const showPdfInWindow = (pdfWindow, blobUrl, filename) => {
  const name = pdfFilename(filename)
  if (!pdfWindow || pdfWindow.closed) {
    downloadPdfBlobUrl(blobUrl, name)
    return 'downloaded'
  }

  const safeName = escapeHtml(name)
  const safeUrl = escapeHtml(blobUrl)
  try {
    pdfWindow.document.open()
    pdfWindow.document.write(`<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8" />
  <title>${safeName}</title>
  <style>
    html, body { height: 100%; margin: 0; }
    body { display: flex; flex-direction: column; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: #f1f5f9; }
    header { display: flex; align-items: center; gap: 8px; padding: 8px 12px; background: #fff; border-bottom: 1px solid #e2e8f0; }
    header span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #334155; font-size: 14px; }
    header a, header button { padding: 6px 14px; border: 1px solid #2563eb; border-radius: 6px; background: #2563eb; color: #fff; font-size: 14px; text-decoration: none; cursor: pointer; }
    header a { background: #fff; color: #2563eb; }
    iframe { flex: 1; width: 100%; border: 0; }
    @media print { header { display: none; } }
  </style>
</head>
<body>
  <header>
    <span>${safeName}</span>
    <button type="button" id="print-pdf">Print</button>
    <a href="${safeUrl}" download="${safeName}">Download</a>
  </header>
  <iframe id="pdf-frame" src="${safeUrl}" title="${safeName}"></iframe>
  <script>
    document.getElementById('print-pdf').addEventListener('click', function () {
      var frame = document.getElementById('pdf-frame');
      try { frame.contentWindow.focus(); frame.contentWindow.print(); }
      catch (error) { window.open(frame.src, '_blank'); }
    });
  </script>
</body>
</html>`)
    pdfWindow.document.close()
    return 'shown'
  } catch {
    // The tab is no longer scriptable (e.g. it navigated away); fall back to navigating it.
    pdfWindow.location.href = blobUrl
    return 'navigated'
  }
}
