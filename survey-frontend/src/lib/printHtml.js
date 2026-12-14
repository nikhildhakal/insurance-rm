// Opens the browser print dialog for a standalone HTML document. It is printed from a hidden
// iframe, so the app's own print styles (and dark mode) can't hide or restyle it.
export const printHtml = (html) => {
  document.getElementById('print-html-frame')?.remove()

  const frame = document.createElement('iframe')
  frame.id = 'print-html-frame'
  frame.setAttribute('aria-hidden', 'true')
  frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;'
  frame.onload = () => {
    frame.contentWindow.addEventListener('afterprint', () => frame.remove(), { once: true })
    frame.contentWindow.focus()
    frame.contentWindow.print()
  }
  frame.srcdoc = html
  document.body.appendChild(frame)
}
