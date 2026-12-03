// Dibuja el certificado de catación (PDF) como imagen dentro del informe del lote.
const box = document.querySelector('[data-certificate]');
const button = document.querySelector('[data-print]');

async function draw() {
    const base = new URL('vendor/pdfjs/', import.meta.url).href;
    const pdfjs = await import(base + 'pdf.min.js');
    pdfjs.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.js';
    const pdf = await pdfjs.getDocument({
        url: box.dataset.certificate, isEvalSupported: false,
        standardFontDataUrl: base + 'standard_fonts/', cMapUrl: base + 'cmaps/', cMapPacked: true,
    }).promise;
    const page = await pdf.getPage(1);
    // Resolución alta para que se lea al imprimirlo en tamaño pequeño.
    const viewport = page.getViewport({ scale: 2.5 });
    const canvas = document.createElement('canvas');
    canvas.width = viewport.width;
    canvas.height = viewport.height;
    await page.render({ canvasContext: canvas.getContext('2d'), viewport, intent: 'print' }).promise;
    const img = new Image();
    img.src = canvas.toDataURL('image/png');
    img.alt = 'Certificado de catación';
    await img.decode();
    box.querySelector('a').replaceChildren(img);
}

if (box) {
    // Que no se imprima antes de que el certificado esté dibujado.
    button.disabled = true;
    draw()
        .catch((error) => {
            console.error(error);
            box.querySelector('a').textContent = 'No se pudo mostrar el certificado. Ábralo aquí.';
        })
        .finally(() => { button.disabled = false; });
}
