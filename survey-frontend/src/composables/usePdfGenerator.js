import { snapdom } from '@zumer/snapdom';
import { showPdfInWindow } from '@/lib/pdfWindow';



const waitForAnimationFrame = () => new Promise(resolve => requestAnimationFrame(resolve));

const trimCanvasWhitespace = (canvas, options = {}) => {
    const ctx = canvas.getContext('2d')
    const { width, height } = canvas
    const imageData = ctx.getImageData(0, 0, width, height)
    const data = imageData.data
    const threshold = Number.isFinite(options.threshold) ? options.threshold : 248
    const pxPerMm = Number.isFinite(options.pageWidthMm) ? width / options.pageWidthMm : width / 210
    const padding = Math.round((Number.isFinite(options.paddingMm) ? options.paddingMm : 3) * pxPerMm)

    let top = height
    let right = 0
    let bottom = 0
    let left = width
    let foundContent = false

    for (let y = 0; y < height; y += 1) {
        for (let x = 0; x < width; x += 1) {
            const index = (y * width + x) * 4
            const alpha = data[index + 3]
            const hasInk = alpha > 10 && (
                data[index] < threshold ||
                data[index + 1] < threshold ||
                data[index + 2] < threshold
            )

            if (!hasInk) continue

            foundContent = true
            if (x < left) left = x
            if (x > right) right = x
            if (y < top) top = y
            if (y > bottom) bottom = y
        }
    }

    if (!foundContent) return canvas

    left = Math.max(0, left - padding)
    top = Math.max(0, top - padding)
    right = Math.min(width - 1, right + padding)
    bottom = Math.min(height - 1, bottom + padding)

    const croppedCanvas = document.createElement('canvas')
    croppedCanvas.width = right - left + 1
    croppedCanvas.height = bottom - top + 1

    const croppedCtx = croppedCanvas.getContext('2d')
    croppedCtx.fillStyle = '#ffffff'
    croppedCtx.fillRect(0, 0, croppedCanvas.width, croppedCanvas.height)
    croppedCtx.drawImage(
        canvas,
        left,
        top,
        croppedCanvas.width,
        croppedCanvas.height,
        0,
        0,
        croppedCanvas.width,
        croppedCanvas.height
    )

    return croppedCanvas
}

const waitForImages = async (element) => {
    const images = Array.from(element.querySelectorAll('img'));
    await Promise.all(images.map(image => {
        if (image.complete) return Promise.resolve();
        return new Promise(resolve => {
            image.addEventListener('load', resolve, { once: true });
            image.addEventListener('error', resolve, { once: true });
        });
    }));
    await waitForAnimationFrame();
    await waitForAnimationFrame();
};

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

const inlineImages = async (element) => {
    await Promise.all(Array.from(element.querySelectorAll('img')).map(async image => {
        if (!image.src || image.src.startsWith('data:')) return
        try {
            const { base64 } = await fetchImageAsBase64(image.src)
            image.src = base64
        } catch (error) {
            console.warn('Failed to inline PDF image:', image.src, error)
        }
    }))
}

const embedAnnexPage = async (pdf, page, pageWidth, pageHeight, margin) => {
    const usableWidth  = pageWidth - margin * 2
    const usableHeight = pageHeight - margin * 2
    const figures      = page.querySelectorAll('figure.annex-item')
    const count        = figures.length
    const gapMm        = 8
    const captionMm    = 5
    const totalGaps    = count > 1 ? (count - 1) * gapMm : 0
    const slotHeight   = (usableHeight - totalGaps) / count

    // px to mm at 96dpi: 1px = 0.2646mm
    const pxToMm = (px) => px * 0.2646

    let yOffset = margin

    for (const figure of figures) {
        const img     = figure.querySelector('img')
        const caption = figure.querySelector('figcaption')?.textContent?.trim() || ''

        if (caption) {
            pdf.setFontSize(9)
            pdf.setFont('helvetica', 'bold')
            pdf.text(caption, margin, yOffset + 4)
        }

        const imageTop    = yOffset + (caption ? captionMm + 1 : 0)
        const imageHeight = slotHeight - (caption ? captionMm + 1 : 0)

        if (img?.src) {
            try {
                const { base64, type } = await fetchImageAsBase64(img.src)

                const naturalW = img.naturalWidth  || parseFloat(img.dataset.width)  || 0
                const naturalH = img.naturalHeight || parseFloat(img.dataset.height) || 0
                const aspectRatio = naturalW && naturalH
                    ? naturalW / naturalH
                    : usableWidth / imageHeight

                // Natural size in mm — never upscale beyond this
                const naturalWMm = pxToMm(naturalW)
                const naturalHMm = pxToMm(naturalH)

                let drawW = Math.min(usableWidth, naturalWMm)   // ← cap to natural width
                let drawH = drawW / aspectRatio

                if (drawH > imageHeight) {
                    drawH = imageHeight
                    drawW = drawH * aspectRatio
                }

                // Also cap height to natural height
                if (naturalHMm && drawH > naturalHMm) {
                    drawH = naturalHMm
                    drawW = drawH * aspectRatio
                }

                const imgFormat = type.includes('png') ? 'PNG' : 'JPEG'
                const xCenter   = margin + (usableWidth - drawW) / 2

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

const addPdfFooter = (pdf, pageWidth, pageHeight, footer = {}) => {
    const leftText = String(footer.leftText || '').trim()
    const rightText = String(footer.rightText || '').trim()

    if (!leftText && !rightText) return

    const marginX = Number.isFinite(footer.marginX) ? footer.marginX : 8
    const y = Number.isFinite(footer.y) ? footer.y : pageHeight - 4
    const fontSize = Number.isFinite(footer.fontSize) ? footer.fontSize : 8

    pdf.setFont('helvetica', 'normal')
    pdf.setFontSize(fontSize)
    pdf.setTextColor(80)

    if (leftText) pdf.text(leftText, marginX, y)
    if (rightText) pdf.text(rightText, pageWidth - marginX, y, { align: 'right' })

    pdf.setTextColor(0)
}

export function usePdfGenerator() {
    const generatePDF = async (element, filename = 'survey-report.pdf', options = {}) => {
        if (!element) return;

        const deferOpenInNewTab = options.deferOpenInNewTab === true;
        // auto_print=1 tabs (opened from the policy list Print button) show the PDF in the same tab.
        const selfNav = new URLSearchParams(window.location.search).get('auto_print') === '1';
        const pdfWindow = options.openInNewTab && !deferOpenInNewTab && !selfNav ? window.open('', '_blank') : null;

        try {
            if (document.fonts?.ready) await document.fonts.ready;
            await waitForImages(element);

            const pages = element.querySelectorAll(options.pageSelector || '.report-page');
            if (pages.length === 0) throw new Error('No .report-page sections found');
            const { default: jsPDF } = await import('jspdf')

            const pdf = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });

            const pageWidth  = 210;
            const pageHeight = 297;
            const margin     = 14;

            for (let i = 0; i < pages.length; i++) {
                const page      = pages[i];
                const isAnnex   = page.dataset.pageType === 'annex';
                const snapAnnex  = options.renderAnnexWithSnapdom === true;

                if (i > 0) pdf.addPage();

                if (isAnnex && !snapAnnex) {
                    await embedAnnexPage(pdf, page, pageWidth, pageHeight, margin);
                    continue;
                }

                // Standard snapdom capture for all other pages
                const clone = page.cloneNode(true);
                clone.style.cssText += ';width:210mm;min-height:297mm;height:297mm;max-height:297mm;box-sizing:border-box;';

                const container = document.createElement('div');
                container.style.cssText = 'position:absolute;top:-99999px;left:-99999px;width:794px;height:1123px;overflow:hidden;margin:0;padding:0;';
                container.appendChild(clone);
                document.body.appendChild(container);

                if (document.fonts?.ready) await document.fonts.ready;
                await inlineImages(clone);
                const capture    = await snapdom(clone, { scale: 3 });
                const imgElement = await capture.toPng();
                document.body.removeChild(container);

                const jpegCanvas        = document.createElement('canvas');
                jpegCanvas.width        = imgElement.naturalWidth;
                jpegCanvas.height       = imgElement.naturalHeight;
                const ctx               = jpegCanvas.getContext('2d');
                ctx.fillStyle           = '#ffffff';
                ctx.fillRect(0, 0, jpegCanvas.width, jpegCanvas.height);
                ctx.drawImage(imgElement, 0, 0);
                const outputCanvas      = options.trimWhitespace
                    ? trimCanvasWhitespace(jpegCanvas, {
                        ...(typeof options.trimWhitespace === 'object' ? options.trimWhitespace : {}),
                        pageWidthMm: pageWidth,
                    })
                    : jpegCanvas
                const imgData           = outputCanvas.toDataURL('image/jpeg', 0.97);
                const pageMargin = Number(options.pageMarginMm || 0);
                const maxWidth   = pageWidth - (pageMargin * 2);
                const maxHeight  = pageHeight - (pageMargin * 2);
                const ratio      = outputCanvas.height / outputCanvas.width;
                const fitHeight  = pageMargin ? Math.min(maxWidth * ratio, maxHeight) : maxWidth * ratio;
                const imageWidth = pageMargin ? fitHeight / ratio : maxWidth;
                const imgHeight  = imageWidth * ratio;
                const xOffset    = pageMargin + (maxWidth - imageWidth) / 2;

                pdf.addImage(imgData, 'JPEG', xOffset, pageMargin, imageWidth, imgHeight);
                addPdfFooter(pdf, pageWidth, pageHeight, options.footer);
            }

            if (options.openInNewTab) {
                const url = pdf.output('bloburl');
                if (selfNav) window.location.href = url;
                else if (!deferOpenInNewTab) showPdfInWindow(pdfWindow, url, filename);
                return url;
            }

            pdf.save(filename);
        } catch (error) {
            if (pdfWindow) pdfWindow.close();
            console.error('PDF generation failed:', error);
            throw error;
        }
    };

    return { generatePDF };
}
