import api from '@/lib/axios'
import { downloadPdfBlobUrl, showPdfInWindow } from '@/lib/pdfWindow'

export function useServerPdfGenerator() {
  const extractPdfStyles = () => {
    let styles = ''
    Array.from(document.styleSheets).forEach((sheet) => {
      try {
        Array.from(sheet.cssRules || []).forEach((rule) => {
          styles += rule.cssText + '\n'
        })
      } catch {
        // Cross-origin stylesheet access might fail silently
      }
    })
    return styles
  }

  const generateServerPDF = async (element, filename = 'document.pdf', options = {}) => {
    if (!element) throw new Error('Target element not found')

    const openInNewTab = options.openInNewTab !== false
    const endpoint = options.endpoint || '/api/pdf/generate'

    // Open window immediately on user click to avoid browser popup blockers
    const selfNav = new URLSearchParams(window.location.search).get('auto_print') === '1' // opened from the policy list Print button
    const pdfWindow = openInNewTab && !selfNav ? window.open('', '_blank') : null
    if (pdfWindow) {
      pdfWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
          <title>Generating PDF...</title>
          <meta charset="utf-8"/>
        </head>
        <body style="
          font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
          display: flex;
          flex-direction: column;
          align-items: center;
          justify-content: center;
          height: 100vh;
          margin: 0;
          background: #f8fafc;
          gap: 16px;
        ">
          <div style="
            width: 48px;
            height: 48px;
            border: 5px solid #cbd5e1;
            border-top: 5px solid #2563eb;
            border-radius: 50%;
            animation: spin 1s linear infinite;
          "></div>
          <p style="
            color: #475569;
            font-size: 16px;
            font-weight: 500;
            margin: 0;
            animation: pulse 1.5s ease-in-out infinite;
          ">
            Generating PDF, please wait...
          </p>
          <style>
            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            @keyframes pulse { 0%, 100% { opacity: 0.5; } 50% { opacity: 1; } }
          </style>
        </body>
        </html>
      `)
    }

    try {
      const cleanFilename = String(filename || 'document').replace(/\.pdf$/i, '')
      const styles = [extractPdfStyles(), options.customStyles || ''].filter(Boolean).join('\n')

      const response = await api.post(
        endpoint,
        {
          html: element.innerHTML,
          styles,
          filename: cleanFilename,
        },
        { responseType: 'blob' },
      )

      const blobUrl = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))

      if (selfNav && openInNewTab) {
        window.location.href = blobUrl
      } else if (openInNewTab) {
        showPdfInWindow(pdfWindow, blobUrl, cleanFilename)
      } else {
        downloadPdfBlobUrl(blobUrl, cleanFilename)
      }

      return blobUrl
    } catch (error) {
      if (pdfWindow) pdfWindow.close()
      throw error
    }
  }

  return {
    extractPdfStyles,
    generateServerPDF,
  }
}

