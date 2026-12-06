const IMAGE_TOOLS = new Set(['image-to-jpg', 'image-to-png', 'resize-image', 'crop-image', 'watermark-image', 'image-converter', 'blur-image']);
const IMAGE_LIMIT = 50 * 1024 * 1024;
const REGION_ERROR = 'Select a region inside the image.';

export function flattenApiError(value) {
    if (typeof value === 'string') return value;
    if (Array.isArray(value)) return value.map(flattenApiError).filter(Boolean).join('\n');
    if (value && typeof value === 'object') {
        return Object.entries(value).map(([key, detail]) => `${key}: ${flattenApiError(detail)}`).join('\n');
    }
    return '';
}

export function downloadName(disposition, fallback) {
    let name = fallback;
    const encoded = disposition?.match(/filename\*\s*=\s*UTF-8''([^;]+)/i);
    const plain = disposition?.match(/filename\s*=\s*(?:"([^"]*)"|([^;]+))/i);
    if (encoded) {
        try { name = decodeURIComponent(encoded[1].trim()); } catch { name = fallback; }
    } else if (plain) name = (plain[1] ?? plain[2]).trim();
    name = name.split(/[\\/]/).pop().replace(/[\x00-\x1f\x7f<>:"|?*]/g, '_').replace(/^\.+|[. ]+$/g, '').slice(0, 180);
    return name || fallback;
}

export function validateRegion(data, dimensions = null) {
    const values = ['x', 'y', 'width', 'height'].map(key => data.get(key));
    if (values.some(value => value === null || String(value).trim() === '')) throw new Error(REGION_ERROR);
    const [x, y, width, height] = values.map(Number);
    if (![x, y, width, height].every(Number.isInteger) || x < 0 || y < 0 || width < 1 || height < 1 || width > 12000 || height > 12000 || width * height > 16000000) throw new Error(REGION_ERROR);
    if (dimensions && (x + width > dimensions.width || y + height > dimensions.height)) throw new Error(REGION_ERROR);
    return { x, y, width, height };
}

export function imageRequest(data, slug, dimensions = null) {
    if (!IMAGE_TOOLS.has(slug)) throw new Error('The request failed. Check the options and try again.');
    const batch = slug === 'image-converter';
    const files = data.getAll(batch ? 'files' : 'file').filter(value => typeof value !== 'string' && value.size > 0);
    if (!files.length) throw new Error('Choose an image first.');
    if (files.length > (batch ? 8 : 1)) throw new Error('Choose up to eight images.');
    const logo = data.get('watermark_type') === 'image' ? data.get('logo') : null;
    if (files.reduce((total, file) => total + file.size, logo?.size || 0) > IMAGE_LIMIT) throw new Error('Image uploads must total 50 MB or less.');
    if (slug === 'crop-image' || (slug === 'blur-image' && data.get('mode') !== 'full')) validateRegion(data, dimensions);
    const common = ['output_format', 'quality', 'background', 'reduce_colors', 'colors', 'lossless', 'tiff_compression'];
    const specific = {
        'resize-image': ['mode', 'width', 'height', 'percentage', 'keep_aspect_ratio', 'allow_upscale', 'preset'],
        'crop-image': ['x', 'y', 'width', 'height', 'ratio'],
        'blur-image': ['radius', 'mode', 'shape', 'feather', ...(data.get('mode') === 'full' ? [] : ['x', 'y', 'width', 'height'])],
        'watermark-image': ['watermark_type', 'text', 'font_size', 'color', 'scale', 'opacity', 'rotation', 'position', 'margin'],
    };
    const result = new FormData();
    files.forEach(file => result.append(batch ? 'files' : 'file', file, file.name));
    if (logo?.size) result.append('logo', logo, logo.name);
    for (const key of [...common, ...(specific[slug] || [])]) {
        const value = data.get(key);
        if (typeof value === 'string' && value !== '') result.append(key, value);
    }
    for (const key of ['reduce_colors', 'lossless', ...(slug === 'resize-image' ? ['keep_aspect_ratio', 'allow_upscale'] : [])]) {
        result.set(key, data.has(key) ? 'true' : 'false');
    }
    return result;
}

export function contractRequest(data) {
    const result = {};
    for (const key of ['contract_type', 'language', 'output_format', 'start_date', 'end_date', 'duration', 'subject', 'amount', 'currency', 'payment_terms', 'termination', 'governing_law', 'jurisdiction']) {
        const value = String(data.get(key) || '').trim();
        if (value) result[key] = value;
    }
    for (const party of ['party_a', 'party_b']) {
        result[party] = {};
        for (const key of ['name', 'address', 'id']) {
            const value = String(data.get(`${party}_${key}`) || '').trim();
            if (value) result[party][key] = value;
        }
    }
    result.custom_clauses = String(data.get('custom_clauses') || '').split(/\r?\n/).map(line => line.trim()).filter(Boolean);
    if (result.custom_clauses.length > 20) throw new Error('Use up to 20 custom clauses.');
    if (result.custom_clauses.some(clause => Array.from(clause).length > 2000)) throw new Error('Each custom clause must be 2,000 characters or less.');
    if (!!result.amount !== !!result.currency) throw new Error('Provide both amount and currency.');
    if (result.end_date && result.end_date < result.start_date) throw new Error('The end date cannot be before the start date.');
    const texts = value => typeof value === 'string' ? Array.from(value).length : Object.values(value).reduce((total, item) => total + texts(item), 0);
    if (texts(result) > 24000) throw new Error('Contract text must total 24,000 characters or less.');
    return result;
}

function toggleGroup(element, visible) {
    if (!element) return;
    element.classList.toggle('hidden', !visible);
    element.querySelectorAll('input, select, textarea').forEach(input => { input.disabled = !visible; });
}

function initializeApiTool(form) {
    const messages = JSON.parse(form.querySelector('[data-api-messages]').textContent);
    const t = message => messages[message] || message;
    const input = name => form.elements.namedItem(name);
    const find = selector => form.querySelector(selector);
    const slug = form.dataset.imageTool || 'contract-generator';
    const isImage = !!form.dataset.imageTool;
    const status = find('[data-api-status]');
    const error = find('[data-api-error]');
    const result = find('[data-api-result]');
    const submit = find('[data-api-submit]');
    find('[data-result-preview]').addEventListener('error', event => event.currentTarget.classList.add('hidden'));
    let controller = null;
    let resultUrl = null;
    let bitmap = null;
    let generation = 0;
    let logoBitmap = null;
    let logoGeneration = 0;

    const drawWatermark = (ctx, canvas, scale) => {
        if (slug !== 'watermark-image') return;
        const image = input('watermark_type').value === 'image';
        const text = input('text').value;
        if ((image && !logoBitmap) || (!image && !text)) return;
        ctx.save();
        const fontSize = Number(input('font_size').value) * scale;
        ctx.font = `${fontSize}px ${getComputedStyle(form).fontFamily}`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.direction = /[\u0590-\u08ff]/.test(text) ? 'rtl' : 'ltr';
        const width = image ? canvas.width * Number(input('scale').value) / 100 : ctx.measureText(text).width;
        const height = image ? width * logoBitmap.height / logoBitmap.width : fontSize * 1.3;
        const rotation = Number(input('rotation').value) * Math.PI / 180;
        const rotatedWidth = Math.abs(width * Math.cos(rotation)) + Math.abs(height * Math.sin(rotation));
        const rotatedHeight = Math.abs(width * Math.sin(rotation)) + Math.abs(height * Math.cos(rotation));
        const margin = Number(input('margin').value) * scale;
        ctx.globalAlpha = Number(input('opacity').value) / 100;
        ctx.fillStyle = input('color').value;
        const stamp = (x, y) => {
            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(rotation);
            if (image) ctx.drawImage(logoBitmap, -width / 2, -height / 2, width, height);
            else ctx.fillText(text, 0, 0);
            ctx.restore();
        };
        const position = input('position').value;
        if (position === 'tile') {
            const pitchX = Math.max(1, rotatedWidth + margin);
            const pitchY = Math.max(1, rotatedHeight + margin);
            let count = 0;
            for (let y = rotatedHeight / 2; y < canvas.height && count < 256; y += pitchY) {
                for (let x = rotatedWidth / 2; x < canvas.width && count < 256; x += pitchX) { stamp(x, y); count++; }
            }
        } else {
            const marginX = Math.min(margin, Math.max(0, (canvas.width - rotatedWidth) / 2));
            const marginY = Math.min(margin, Math.max(0, (canvas.height - rotatedHeight) / 2));
            const x = position.endsWith('left') ? marginX + rotatedWidth / 2 : position.endsWith('right') ? canvas.width - marginX - rotatedWidth / 2 : canvas.width / 2;
            const y = position.startsWith('top') ? marginY + rotatedHeight / 2 : position.startsWith('bottom') ? canvas.height - marginY - rotatedHeight / 2 : canvas.height / 2;
            stamp(x, y);
        }
        ctx.restore();
    };

    const setStage = number => {
        find('[data-api-editor]').classList.toggle('hidden', number !== 1);
        find('[data-api-cancel]').classList.toggle('hidden', number !== 2);
        status.classList.toggle('hidden', number !== 2);
        form.querySelectorAll('[data-api-step]').forEach(step => {
            const active = Number(step.dataset.apiStep) === number;
            const complete = Number(step.dataset.apiStep) < number;
            if (active) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
            const dot = step.querySelector('[data-step-dot]');
            for (const name of ['border-fn-blue', 'bg-fn-blue', 'text-white']) dot.classList.toggle(name, active);
            for (const name of ['border-fn-green/40', 'bg-fn-green/10', 'text-fn-green']) dot.classList.toggle(name, complete);
            for (const name of ['border-fn-text/20', 'bg-fn-surface', 'text-fn-text3']) dot.classList.toggle(name, !active && !complete);
            const label = step.querySelector('[data-step-label]');
            label.classList.toggle('text-fn-text', active);
            label.classList.toggle('text-fn-green', complete);
            label.classList.toggle('text-fn-text3', !active && !complete);
        });
    };

    const cancelRequest = () => {
        controller?.abort();
        controller = null;
        submit.disabled = false;
        form.setAttribute('aria-busy', 'false');
        status.classList.add('hidden');
        setStage(1);
    };

    const clearResult = () => {
        result.classList.add('hidden');
        const preview = find('[data-result-preview]');
        preview.classList.add('hidden');
        preview.removeAttribute('src');
        find('[data-result-download]').removeAttribute('href');
        if (resultUrl) URL.revokeObjectURL(resultUrl);
        resultUrl = null;
    };
    const showError = message => {
        setStage(1);
        error.textContent = t(message);
        error.classList.remove('hidden');
    };
    const regionActive = () => slug === 'crop-image' || (slug === 'blur-image' && input('mode').value !== 'full');
    const draw = () => {
        const canvas = find('[data-selection-canvas]');
        if (!canvas || !bitmap) return;
        canvas.style.touchAction = regionActive() ? 'none' : 'pan-y';
        canvas.style.cursor = regionActive() ? 'crosshair' : 'default';
        const scale = Math.min(1, 1200 / Math.max(bitmap.width, bitmap.height));
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const ctx = canvas.getContext('2d');
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        drawWatermark(ctx, canvas, scale);
        if (!regionActive()) return;
        const x = Number(input('x').value) * scale;
        const y = Number(input('y').value) * scale;
        const width = Number(input('width').value) * scale;
        const height = Number(input('height').value) * scale;
        ctx.lineWidth = 3;
        ctx.strokeStyle = '#38bdf8';
        ctx.fillStyle = '#38bdf833';
        ctx.beginPath();
        if (input('shape')?.value === 'ellipse') ctx.ellipse(x + width / 2, y + height / 2, Math.max(0, width / 2), Math.max(0, height / 2), 0, 0, Math.PI * 2);
        else ctx.rect(x, y, width, height);
        ctx.fill();
        ctx.stroke();
    };
    const effectiveFormat = () => {
        if (slug === 'image-to-jpg') return 'jpg';
        if (slug === 'image-to-png') return 'png';
        const chosen = input('output_format')?.value;
        if (chosen !== 'original') return chosen;
        let extension = input(slug === 'image-converter' ? 'files' : 'file').files[0]?.name.split('.').pop().toLowerCase();
        return { jpeg: 'jpg', tif: 'tiff', heic: 'png', heif: 'png' }[extension] || extension || 'png';
    };
    const update = () => {
        form.querySelectorAll('[data-option-for]').forEach(button => {
            const selected = input(button.dataset.optionFor).value === button.dataset.optionValue;
            button.setAttribute('aria-pressed', String(selected));
            for (const name of ['border-fn-blue', 'bg-fn-blue', 'text-white']) button.classList.toggle(name, selected);
            for (const name of ['border-fn-text/10', 'bg-fn-surface', 'text-fn-text2']) button.classList.toggle(name, !selected);
        });
        form.querySelectorAll('[data-range-value]').forEach(output => { output.value = input(output.dataset.rangeValue).value; });
        if (!isImage) {
            const paid = input('contract_type').value !== 'nda';
            for (const key of ['amount', 'currency', 'payment_terms']) input(key).required = paid;
            input('end_date').min = input('start_date').value;
            return;
        }
        find('[data-preview-placeholder]')?.classList.toggle('hidden', !!bitmap);
        if (slug === 'resize-image') {
            const mode = input('mode').value;
            toggleGroup(find('[data-dimension-fields]'), mode !== 'percentage');
            toggleGroup(find('[data-percentage-fields]'), mode === 'percentage');
            input('percentage').required = mode === 'percentage';
            input('width').required = ['fit', 'cover', 'stretch'].includes(mode);
            input('height').required = ['fit', 'cover', 'stretch'].includes(mode);
            input('preset').disabled = mode === 'percentage';
            input('keep_aspect_ratio').disabled = mode !== 'dimensions';
        }
        if (slug === 'watermark-image') {
            const logo = input('watermark_type').value === 'image';
            toggleGroup(find('[data-watermark-text]'), !logo);
            toggleGroup(find('[data-watermark-logo]'), logo);
            input('text').required = !logo;
            input('logo').required = logo;
        }
        toggleGroup(find('[data-region-fields]'), regionActive());
        toggleGroup(find('[data-blur-region-options]'), regionActive());
        const format = effectiveFormat();
        toggleGroup(find('[data-jpeg-options]'), ['jpg', 'webp', 'avif'].includes(format));
        if (input('quality')) input('quality').min = format === 'jpg' ? '60' : '1';
        toggleGroup(find('[data-background-options]'), ['jpg', 'bmp'].includes(format));
        toggleGroup(find('[data-png-options]'), format === 'png');
        toggleGroup(find('[data-palette-options]'), format === 'gif' || (format === 'png' && input('reduce_colors').checked));
        toggleGroup(find('[data-webp-options]'), format === 'webp');
        toggleGroup(find('[data-tiff-options]'), format === 'tiff');
        draw();
    };

    if (isImage) {
        const source = input(slug === 'image-converter' ? 'files' : 'file');
        const canvas = find('[data-selection-canvas]');
        const loadPreview = async () => {
            cancelRequest();
            const current = ++generation;
            clearResult();
            error.classList.add('hidden');
            bitmap?.close();
            bitmap = null;
            find('[data-image-preview]').classList.add('hidden');
            find('[data-preview-warning]').classList.add('hidden');
            const files = Array.from(source.files);
            if (['crop-image', 'blur-image'].includes(slug)) {
                input('x').value = 0;
                input('y').value = 0;
                input('width').value = '';
                input('height').value = '';
            }
            find('[data-file-list]').textContent = files.map(file => `${file.name} · ${(file.size / 1048576).toFixed(2)} MB`).join('\n');
            find('[data-file-list]').classList.toggle('hidden', !files.length);
            find('[data-source-summary]').classList.toggle('hidden', !files.length);
            find('[data-source-summary]').classList.toggle('flex', !!files.length);
            update();
            if (!files.length) return;
            if (files.length > (slug === 'image-converter' ? 8 : 1)) return showError('Choose up to eight images.');
            if (files.reduce((sum, file) => sum + file.size, 0) > IMAGE_LIMIT) return showError('Image uploads must total 50 MB or less.');
            let decoded;
            try { decoded = await createImageBitmap(files[0], { imageOrientation: 'from-image' }); }
            catch {
                if (current !== generation) return;
                find('[data-preview-warning]').textContent = t('Preview unavailable. You can still submit the file and enter coordinates manually.');
                find('[data-preview-warning]').classList.remove('hidden');
                return;
            }
            if (current !== generation) { decoded.close(); return; }
            if (decoded.width > 12000 || decoded.height > 12000 || decoded.width * decoded.height > 16000000) {
                decoded.close();
                return showError('Images must be at most 16 million pixels and 12,000 pixels per side.');
            }
            bitmap = decoded;
            find('[data-preview-placeholder]')?.classList.add('hidden');
            find('[data-image-dimensions]').textContent = `${bitmap.width} × ${bitmap.height} px`;
            if (['crop-image', 'blur-image'].includes(slug)) {
                input('x').value = 0;
                input('y').value = 0;
                input('width').value = bitmap.width;
                input('height').value = bitmap.height;
            }
            find('[data-image-preview]').classList.remove('hidden');
            draw();
        };
        source.addEventListener('change', loadPreview);
        input('logo')?.addEventListener('change', async () => {
            const current = ++logoGeneration;
            logoBitmap?.close();
            logoBitmap = null;
            draw();
            const file = input('logo').files[0];
            if (!file || file.size > IMAGE_LIMIT) return;
            try {
                const decoded = await createImageBitmap(file, { imageOrientation: 'from-image' });
                if (current !== logoGeneration || decoded.width * decoded.height > 16000000 || decoded.width > 12000 || decoded.height > 12000) { decoded.close(); return; }
                logoBitmap = decoded;
                draw();
            } catch { /* The API can support image codecs that the browser cannot preview. */ }
        });
        find('[data-remove-source]').addEventListener('click', () => {
            source.value = '';
            loadPreview();
        });
        const drop = find('[data-image-drop]');
        drop.addEventListener('dragover', event => event.preventDefault());
        drop.addEventListener('drop', event => {
            event.preventDefault();
            const transfer = new DataTransfer();
            for (const file of event.dataTransfer.files) transfer.items.add(file);
            source.files = transfer.files;
            loadPreview();
        });
        let start = null;
        const applyRatio = (width, height) => {
            const ratio = input('ratio')?.value;
            if (ratio && ratio !== 'free') {
                const [a, b] = ratio.split(':').map(Number);
                width = Math.min(width, Math.floor(height * a / b));
                height = Math.round(width * b / a);
            }
            return { width, height };
        };
        input('ratio')?.addEventListener('change', () => {
            if (!bitmap) return;
            const x = Number(input('x').value);
            const y = Number(input('y').value);
            if (x < 0 || y < 0 || x >= bitmap.width || y >= bitmap.height) return;
            const size = applyRatio(Math.min(Number(input('width').value) || bitmap.width, bitmap.width - x), Math.min(Number(input('height').value) || bitmap.height, bitmap.height - y));
            input('width').value = size.width;
            input('height').value = size.height;
            draw();
        });
        const point = event => {
            const rect = canvas.getBoundingClientRect();
            return { x: Math.round(Math.max(0, Math.min(bitmap.width, (event.clientX - rect.left) / rect.width * bitmap.width))), y: Math.round(Math.max(0, Math.min(bitmap.height, (event.clientY - rect.top) / rect.height * bitmap.height))) };
        };
        canvas.addEventListener('pointerdown', event => {
            if (!bitmap || !regionActive()) return;
            start = point(event);
            canvas.setPointerCapture(event.pointerId);
        });
        const select = event => {
            if (!start || !bitmap) return;
            const end = point(event);
            const { width, height } = applyRatio(Math.abs(end.x - start.x), Math.abs(end.y - start.y));
            input('x').value = end.x >= start.x ? start.x : start.x - width;
            input('y').value = end.y >= start.y ? start.y : start.y - height;
            input('width').value = width;
            input('height').value = height;
            draw();
        };
        canvas.addEventListener('pointermove', select);
        canvas.addEventListener('pointerup', event => { select(event); start = null; });
        canvas.addEventListener('pointercancel', () => { start = null; });
        input('preset')?.addEventListener('change', () => {
            const presets = { 'instagram-square': [1080, 1080], 'instagram-portrait': [1080, 1350], story: [1080, 1920], 'facebook-cover': [1640, 924], 'youtube-thumbnail': [1280, 720] };
            const dimensions = presets[input('preset').value];
            if (dimensions) [input('width').value, input('height').value] = dimensions;
        });
    }

    form.addEventListener('click', event => {
        const button = event.target.closest('[data-option-for]');
        if (!button) return;
        const field = input(button.dataset.optionFor);
        field.value = button.dataset.optionValue;
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    });
    form.addEventListener('input', () => {
        cancelRequest();
        clearResult();
        error.classList.add('hidden');
        if (!isImage && input('currency')) input('currency').value = input('currency').value.toUpperCase();
        update();
    });
    form.addEventListener('change', update);
    form.addEventListener('reset', () => {
        controller?.abort();
        controller = null;
        generation++;
        logoGeneration++;
        bitmap?.close();
        bitmap = null;
        logoBitmap?.close();
        logoBitmap = null;
        clearResult();
        error.classList.add('hidden');
        status.classList.add('hidden');
        submit.disabled = false;
        form.setAttribute('aria-busy', 'false');
        for (const selector of ['[data-image-preview]', '[data-preview-warning]', '[data-file-list]', '[data-source-summary]']) find(selector)?.classList.add('hidden');
        find('[data-source-summary]')?.classList.remove('flex');
        setStage(1);
        setTimeout(update, 0);
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (controller || !form.reportValidity()) return;
        error.classList.add('hidden');
        clearResult();
        let body;
        try {
            const data = new FormData(form);
            if (slug === 'resize-image' && data.get('mode') === 'dimensions' && !data.get('width') && !data.get('height')) {
                input('width').required = true;
                form.reportValidity();
                return;
            }
            body = isImage ? imageRequest(data, slug, bitmap) : JSON.stringify(contractRequest(data));
        } catch (failure) { showError(failure.message); return; }
        const request = new AbortController();
        controller = request;
        submit.disabled = true;
        form.setAttribute('aria-busy', 'true');
        find('[data-status-text]').textContent = t(isImage ? 'Working on your file…' : 'Generating your contract…');
        setStage(2);
        status.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        const timeout = setTimeout(() => request.abort(), 180000);
        try {
            const response = await fetch(form.dataset.apiUrl, {
                method: 'POST', body, credentials: 'omit', signal: request.signal,
                headers: isImage ? {} : { 'Content-Type': 'application/json' },
            });
            const type = response.headers.get('Content-Type') || '';
            if (!response.ok || type.includes('json')) {
                let detail;
                try { const payload = await response.json(); detail = flattenApiError(payload.error ?? payload.detail ?? payload); } catch { /* A non-JSON error uses the translated fallback. */ }
                throw new Error(detail || 'The request failed. Check the options and try again.');
            }
            if (type.includes('text/') || type.includes('html')) throw new Error('The service returned an unexpected file.');
            const blob = await response.blob();
            if (!blob.size) throw new Error('The service returned an unexpected file.');
            if (controller !== request) return;
            const zip = type.includes('zip') && !type.includes('officedocument');
            const extensions = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp', 'image/gif': 'gif', 'image/bmp': 'bmp', 'image/tiff': 'tiff', 'image/avif': 'avif', 'image/x-icon': 'ico', 'image/vnd.microsoft.icon': 'ico' };
            const extension = isImage ? (zip ? 'zip' : (extensions[type.split(';')[0]] || effectiveFormat() || 'png')) : input('output_format').value;
            const filename = downloadName(response.headers.get('Content-Disposition'), `${isImage ? (zip ? 'images' : slug) : 'contract'}.${extension}`);
            resultUrl = URL.createObjectURL(blob);
            const link = find('[data-result-download]');
            link.href = resultUrl;
            link.download = filename;
            find('[data-result-name]').textContent = filename;
            if (isImage && type.startsWith('image/')) {
                const preview = find('[data-result-preview]');
                preview.src = resultUrl;
                preview.classList.remove('hidden');
            }
            result.classList.remove('hidden');
            setStage(3);
            result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (failure) {
            if (controller !== request) return;
            showError(failure.name === 'AbortError' || failure instanceof TypeError ? 'Unable to reach the service. Check your connection and try again.' : failure.message);
            status.classList.add('hidden');
        } finally {
            clearTimeout(timeout);
            if (controller === request) {
                controller = null;
                submit.disabled = false;
                form.setAttribute('aria-busy', 'false');
            }
        }
    });
    window.addEventListener('pagehide', () => { controller?.abort(); bitmap?.close(); logoBitmap?.close(); if (resultUrl) URL.revokeObjectURL(resultUrl); });
    update();
    setStage(1);
}

if (typeof document !== 'undefined') {
    const initialize = () => document.querySelectorAll('[data-image-tool], [data-contract-tool]').forEach(initializeApiTool);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
    else initialize();
}
