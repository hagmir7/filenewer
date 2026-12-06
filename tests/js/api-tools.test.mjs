import { test } from 'node:test';
import assert from 'node:assert/strict';
import { imageRequest, contractRequest, validateRegion, flattenApiError, downloadName } from '../../resources/js/api-tools.js';

const imageData = (batch = false) => {
    const data = new FormData();
    data.append(batch ? 'files' : 'file', new File(['synthetic image'], 'example.png', { type: 'image/png' }));
    return data;
};

test('image requests send documented multipart fields and omit unrelated parameters', () => {
    const data = imageData();
    for (const [key, value] of Object.entries({ mode: 'background', radius: '14', shape: 'ellipse', feather: '5', x: '10', y: '20', width: '30', height: '40', output_format: 'webp', quality: '85', lossless: 'true', _token: 'not-needed', text: 'not-a-watermark' })) data.set(key, value);
    const result = imageRequest(data, 'blur-image', { width: 100, height: 100 });
    assert.equal(result.get('file').name, 'example.png');
    assert.equal(result.get('mode'), 'background');
    assert.equal(result.get('x'), '10');
    assert.equal(result.get('lossless'), 'true');
    assert.equal(result.get('_token'), null);
    assert.equal(result.get('text'), null);
    data.set('mode', 'full');
    assert.equal(imageRequest(data, 'blur-image').get('x'), null);
});

test('batch conversion repeats files and single-file routes do not become batches', () => {
    const data = imageData(true);
    data.append('files', new File(['second'], 'second.jpg'));
    data.set('output_format', 'png');
    const result = imageRequest(data, 'image-converter');
    assert.equal(result.getAll('files').length, 2);
    assert.equal(result.get('file'), null);
    for (let index = 2; index < 9; index++) data.append('files', new File(['x'], `${index}.png`));
    assert.throws(() => imageRequest(data, 'image-converter'), /eight/);
    assert.throws(() => imageRequest(new FormData(), 'blur-image'), /Choose an image/);
});

test('coordinates use integer oriented-source bounds and reject empty, zero, and overflow regions', () => {
    const data = new FormData();
    for (const [key, value] of Object.entries({ x: '10', y: '5', width: '90', height: '45' })) data.set(key, value);
    assert.deepEqual(validateRegion(data, { width: 100, height: 50 }), { x: 10, y: 5, width: 90, height: 45 });
    for (const [key, value] of [['width', '91'], ['x', '-1'], ['y', '0.5'], ['height', '0'], ['width', '']]) {
        const invalid = new FormData();
        for (const [field, current] of data) invalid.set(field, current);
        invalid.set(key, value);
        assert.throws(() => validateRegion(invalid, { width: 100, height: 50 }), /Select a region/);
    }
});

test('resize booleans retain unchecked false values and logo uploads accompany only logo watermarks', () => {
    const data = imageData();
    data.set('mode', 'percentage');
    data.set('percentage', '25');
    data.set('keep_aspect_ratio', 'true');
    let result = imageRequest(data, 'resize-image');
    assert.equal(result.get('allow_upscale'), 'false');
    assert.equal(result.get('keep_aspect_ratio'), 'true');
    data.set('watermark_type', 'image');
    data.set('logo', new File(['logo'], 'logo.png'));
    result = imageRequest(data, 'watermark-image');
    assert.equal(result.get('logo').name, 'logo.png');
    data.set('watermark_type', 'text');
    assert.equal(imageRequest(data, 'watermark-image').get('logo'), null);
});

test('contract serialization preserves decimal strings and nested parties without HTML processing', () => {
    const data = new FormData();
    for (const [key, value] of Object.entries({ contract_type: 'service', language: 'ar', output_format: 'docx', party_a_name: 'Example Studio', party_a_address: '12 Example Street', party_b_name: 'Sample Client', party_b_address: '34 Sample Road', start_date: '2026-12-06', amount: '1500.00', currency: 'MAD', subject: '<plain text>', custom_clauses: 'First clause\n\nSecond clause' })) data.set(key, value);
    const result = contractRequest(data);
    assert.deepEqual(result.party_a, { name: 'Example Studio', address: '12 Example Street' });
    assert.equal(result.amount, '1500.00');
    assert.equal(result.subject, '<plain text>');
    assert.deepEqual(result.custom_clauses, ['First clause', 'Second clause']);
    assert.equal(result.end_date, undefined);
    data.set('end_date', '2026-01-01');
    assert.throws(() => contractRequest(data), /end date/);
    data.delete('end_date');
    data.delete('amount');
    assert.throws(() => contractRequest(data), /both amount and currency/);
});

test('contract validation enforces clause and text limits before submission', () => {
    const data = new FormData();
    data.set('custom_clauses', Array(21).fill('clause').join('\n'));
    assert.throws(() => contractRequest(data), /20 custom clauses/);
    data.set('custom_clauses', 'x'.repeat(2001));
    assert.throws(() => contractRequest(data), /2,000/);
    data.delete('custom_clauses');
    data.set('subject', 'x'.repeat(24001));
    assert.throws(() => contractRequest(data), /24,000/);
});

test('download headers support Unicode filenames and remove paths and unsafe characters', () => {
    assert.equal(downloadName("attachment; filename*=UTF-8''%D8%B9%D9%82%D8%AF.pdf", 'contract.pdf'), 'عقد.pdf');
    assert.equal(downloadName('attachment; filename="../../image.png"', 'image.png'), 'image.png');
    assert.equal(downloadName('attachment; filename="bad:name?.png"', 'image.png'), 'bad_name_.png');
    assert.equal(downloadName(null, 'images.zip'), 'images.zip');
    assert.equal(downloadName("attachment; filename*=UTF-8''%broken", 'image.png'), 'image.png');
});

test('nested field errors remain readable and retain all messages', () => {
    assert.equal(flattenApiError({ party_a: { address: ['Required.'] }, amount: ['Invalid.', 'Too large.'] }), 'party_a: address: Required.\namount: Invalid.\nToo large.');
    assert.equal(flattenApiError('Unsupported codec.'), 'Unsupported codec.');
});
