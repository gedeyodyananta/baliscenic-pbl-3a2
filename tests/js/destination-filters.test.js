import assert from 'node:assert/strict';
import test from 'node:test';
import { readFileSync } from 'node:fs';
import { buildDestinationUrl, syncActiveFilter } from '../../public/js/destination-filters.js';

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

test('sort changes preserve search and category and reset the server page', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?category=Air%20Terjun&search=Sekumpul&page=2`,
        { sort: 'price_asc' },
    );

    assert.equal(url.searchParams.get('category'), 'Air Terjun');
    assert.equal(url.searchParams.get('search'), 'Sekumpul');
    assert.equal(url.searchParams.get('sort'), 'price_asc');
    assert.equal(url.searchParams.has('page'), false);
});

test('search and category changes preserve active sort', () => {
    const afterSearch = buildDestinationUrl(
        `${destinationUrl}?category=Gunung&sort=highest_rated&page=2`,
        { search: 'Batur' },
    );
    assert.equal(afterSearch.searchParams.get('sort'), 'highest_rated');
    assert.equal(afterSearch.searchParams.has('page'), false);

    const afterCategory = buildDestinationUrl(
        `${destinationUrl}?search=Batur&sort=most_popular&page=3`,
        { category: 'Gunung' },
    );
    assert.equal(afterCategory.searchParams.get('sort'), 'most_popular');
    assert.equal(afterCategory.searchParams.has('page'), false);
});

test('clearing sort removes its query parameter', () => {
    const url = buildDestinationUrl(
        `${destinationUrl}?sort=price_desc&page=2`,
        { sort: '' },
    );

    assert.equal(url.searchParams.has('sort'), false);
    assert.equal(url.searchParams.has('page'), false);
});
test('switching and resetting categories moves the only aria-current indicator', () => {
    const links = ['', 'Air Terjun', 'Gunung'].map(category => ({
        dataset: { category },
        attributes: new Map(),
        setAttribute(name, value) { this.attributes.set(name, value); },
        removeAttribute(name) { this.attributes.delete(name); },
    }));
    const nav = { querySelectorAll: () => links };
    links[0].attributes.set('aria-current', 'page');

    for (const category of ['Air Terjun', 'Gunung', '']) {
        syncActiveFilter(nav, buildDestinationUrl(destinationUrl, { category }));
        assert.deepEqual(
            links.filter(link => link.attributes.get('aria-current') === 'page').map(link => link.dataset.category),
            [category],
        );
    }
});

test('only the current destination link gets a category underline', () => {
    const css = readFileSync(new URL('../../public/css/destination-pages.css', import.meta.url), 'utf8');
    const view = readFileSync(new URL('../../resources/views/destinations/index.blade.php', import.meta.url), 'utf8');
    assert.match(css, /\.dest-explore-filter\[aria-current="page"\]\s*\{\s*border-color:\s*var\(--dest-forest\)/);
    assert.doesNotMatch(css, /\.dest-explore-filter:(?:hover|focus)[^{]*\{[^}]*border-color:/);
    assert.doesNotMatch(view, /class="dest-explore-filter[^"]*is-active/);
});
