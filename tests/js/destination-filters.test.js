import assert from 'node:assert/strict';
import test from 'node:test';
import { buildDestinationUrl } from '../../public/js/destination-filters.js';

const destinationUrl = 'http://baliscenic.test/destinations';

test('search changes preserve category and reset the server page', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?category=Air%20Terjun&search=Sekumpul&page=2`,
        { search: 'Nungnung' },
    );

    assert.equal(url.searchParams.get('category'), 'Air Terjun');
    assert.equal(url.searchParams.get('search'), 'Nungnung');
    assert.equal(url.searchParams.has('page'), false);
});

test('category changes preserve the current search and reset the server page', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?category=Gunung&search=Batur&page=2`,
        { category: 'Air Terjun' },
    );

    assert.equal(url.searchParams.get('category'), 'Air Terjun');
    assert.equal(url.searchParams.get('search'), 'Batur');
    assert.equal(url.searchParams.has('page'), false);
});

test('clearing search removes its query parameter', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?category=Air%20Terjun&search=Sekumpul&page=2`,
        { search: '' },
    );

    assert.equal(url.searchParams.has('search'), false);
    assert.equal(url.searchParams.get('category'), 'Air Terjun');
    assert.equal(url.searchParams.has('page'), false);
});

test('resetting filters returns to all destinations without query parameters', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?category=Air%20Terjun&search=Sekumpul&page=2`,
        { category: '', search: '' },
    );

    assert.equal(url.pathname, '/destinations');
    assert.equal(url.search, '');
});

test('pagination keeps the selected filters and requested page', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?category=Air%20Terjun&search=Sekumpul&page=2`,
        { page: 3 },
    );

    assert.equal(url.searchParams.get('category'), 'Air Terjun');
    assert.equal(url.searchParams.get('search'), 'Sekumpul');
    assert.equal(url.searchParams.get('page'), '3');
});
