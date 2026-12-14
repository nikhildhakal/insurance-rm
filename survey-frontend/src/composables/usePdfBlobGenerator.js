import { snapdom } from '@zumer/snapdom'


const waitForAnimationFrame = () => new Promise(resolve => requestAnimationFrame(resolve))

const waitForImages = async (element) => {
    const images = Array.from(element.querySelectorAll('img'))
    await Promise.all(images.map(image => {
        if (image.complete) return Promise.resolve()
        return new Promise(resolve => {
            image.addEventListener('load', resolve, { once: true })
            image.addEventListener('error', resolve, { once: true })
        })
    }))
    await waitForAnimationFrame()
    await waitForAnimationFrame()
}

const fetchImageAsBase64 = async (src) => {
    const response = await fetch(src, {
        credentials: 'include',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'image/*',
        }
    })
    if (!response.ok) throw new Error(`HTTP ${response.status}: ${response.statusText}`)
    const blob = await response.blob()
    if (blob.size === 0) throw new Error('Empty blob')
    return new Promise((resolve, reject) => {
        const reader = new FileReader()
        reader.onload = () => resolve({ base64: reader.result, type: blob.type })
        reader.onerror = reject
        reader.readAsDataURL(blob)
    })
}

const embedAnnexPage = async (pdf, page, pageWidth, pageHeight, margin) => {
    const usableWidth = pageWidth - margin * 2
    const usableHeight = pageHeight - margin * 2
    const figures = page.querySelectorAll('figure.annex-item')
    const count = figures.length
    const gapMm = 8
    const captionMm = 5
    const totalGaps = count > 1 ? (count - 1) * gapMm : 0
    const slotHeight = (usableHeight - totalGaps) / count

    const pxToMm = (px) => px * 0.2646

    let yOffset = margin

    for (const figure of figures) {
        const img = figure.querySelector('img')
        const caption = figure.querySelector('figcaption')?.textContent?.trim() || ''

        if (caption) {
            pdf.setFontSize(9)
            pdf.setFont('helvetica', 'bold')
            pdf.text(caption, margin, yOffset + 4)
        }

        const imageTop = yOffset + (caption ? captionMm + 1 : 0)
        const imageHeight = slotHeight - (caption ? captionMm + 1 : 0)

        if (img?.src) {
            try {
                const { base64, type } = await fetchImageAsBase64(img.src)

                const naturalW = img.naturalWidth || parseFloat(img.dataset.width) || 0
                const naturalH = img.naturalHeight || parseFloat(img.dataset.height) || 0
                const aspectRatio = naturalW && naturalH
                    ? naturalW / naturalH
                    : usableWidth / imageHeight

                const naturalWMm = pxToMm(naturalW)
                const naturalHMm = pxToMm(naturalH)

                let drawW = Math.min(usableWidth, naturalWMm)
                let drawH = drawW / aspectRatio

                if (drawH > imageHeight) {
                    drawH = imageHeight
                    drawW = drawH * aspectRatio
                }

                if (naturalHMm && drawH > naturalHMm) {
                    drawH = naturalHMm
                    drawW = drawH * aspectRatio
                }

                const imgFormat = type.includes('png') ? 'PNG' : 'JPEG'
                const xCenter = margin + (usableWidth - drawW) / 2

                pdf.addImage(base64, imgFormat, xCenter, imageTop, drawW, drawH)
            } catch (e) {
                console.warn('Failed to embed annex image:', img.src, e)
                pdf.setFontSize(8)
                pdf.setTextColor(150)
                pdf.text('[Image could not be loaded]', margin, imageTop + imageHeight / 2)
                pdf.setTextColor(0)
            }
        }

        yOffset += slotHeight + gapMm
    }
}

export function usePdfBlobGenerator() {
    const generatePDFBlob = async (element, options = {}) => {
        if (!element) return null

        await waitForImages(element)

        const pages = element.querySelectorAll('.report-page')
        if (pages.length === 0) {
            if (options.allowEmpty) return null
            throw new Error('No .report-page sections found')
        }
        const { default: jsPDF } = await import('jspdf')

        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4'
        })

        const pageWidth = 210
        const pageHeight = 297
        const margin = 14

        const scale = Number.isFinite(options.scale) ? options.scale : 2
        const jpegQuality = Number.isFinite(options.jpegQuality) ? options.jpegQuality : 0.85

        for (let i = 0; i < pages.length; i++) {
            const page = pages[i]
            const isAnnex = page.dataset.pageType === 'annex'

            if (i > 0) pdf.addPage()

            if (isAnnex) {
                await embedAnnexPage(pdf, page, pageWidth, pageHeight, margin)
                continue
            }

            const clone = page.cloneNode(true)
            clone.style.cssText += ';width:210mm;min-height:297mm;height:297mm;max-height:297mm;box-sizing:border-box;'

            const container = document.createElement('div')
            container.style.cssText = 'position:absolute;top:-99999px;left:-99999px;width:794px;height:1123px;overflow:hidden;margin:0;padding:0;'
            container.appendChild(clone)
            document.body.appendChild(container)

            const capture = await snapdom(clone, { scale })
            const imgElement = await capture.toPng()
            document.body.removeChild(container)

            const jpegCanvas = document.createElement('canvas')
            jpegCanvas.width = imgElement.naturalWidth
            jpegCanvas.height = imgElement.naturalHeight
            const ctx = jpegCanvas.getContext('2d')
            ctx.fillStyle = '#ffffff'
            ctx.fillRect(0, 0, jpegCanvas.width, jpegCanvas.height)
            ctx.drawImage(imgElement, 0, 0)
            const imgData = jpegCanvas.toDataURL('image/jpeg', jpegQuality)
            const imgHeight = (jpegCanvas.height * pageWidth) / jpegCanvas.width

            pdf.addImage(imgData, 'JPEG', 0, 0, pageWidth, imgHeight)
        }

        return pdf.output('blob')
    }

    return { generatePDFBlob }
}

