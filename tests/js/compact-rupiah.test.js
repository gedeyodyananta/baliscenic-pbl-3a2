import assert from 'node:assert/strict';
import test from 'node:test';
import { formatCompactRupiah } from '../../public/js/compact-rupiah.js';

test('formats Rupiah chart values with Indonesian compact units', () => {
    assert.equal(formatCompactRupiah(0), 'Rp0');
    assert.equal(formatCompactRupiah(950), 'Rp950');
    assert.equal(formatCompactRupiah(5000), 'Rp5k');
    assert.equal(formatCompactRupiah(500000), 'Rp500k');
    assert.equal(formatCompactRupiah(999950), 'Rp1jt');
    assert.equal(formatCompactRupiah(1000000), 'Rp1jt');
    assert.equal(formatCompactRupiah(1500000), 'Rp1,5jt');
    assert.equal(formatCompactRupiah(999950000), 'Rp1m');
    assert.equal(formatCompactRupiah(1000000000), 'Rp1m');
    assert.equal(formatCompactRupiah(1250000000), 'Rp1,3m');
});

test('rejects values that cannot be represented as a Rupiah amount', () => {
    assert.throws(() => formatCompactRupiah(Number.NaN), TypeError);
    assert.throws(() => formatCompactRupiah(Number.POSITIVE_INFINITY), TypeError);
    assert.throws(() => formatCompactRupiah('5000'), TypeError);
});
