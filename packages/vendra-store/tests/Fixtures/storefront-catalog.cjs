const {existsSync, readFileSync} = require('node:fs');
const {createServer} = require('node:https');

const product = {
    token: 'LIVE-ROSES',
    name: {en: 'Private API garden roses'},
    description: {en: 'Product served by the integration backend.'},
    inStock: true,
    latestProductPrice: {amount: 59, currency: 'USD'},
};

const post = {
    id: 21,
    active: true,
    slug: {en: 'garden-notes', fa: 'یادداشت‌های-باغ'},
    name: {en: 'Notes from the private garden', fa: 'یادداشت‌های باغ خصوصی'},
    description: {en: 'Fresh notes from the private API.', fa: 'یادداشت‌های تازه از باغ.'},
};

createServer({
    cert: readFileSync('/fixture/catalog.pem'),
    key: readFileSync('/fixture/catalog-key.pem'),
}, (request, response) => {
    const {pathname, searchParams} = new URL(request.url, 'https://catalog.test');
    const locale = request.headers['accept-language'];

    if (!['https://storefront.test', 'https://disabled.storefront.test'].includes(request.headers.origin) || !['en', 'fa'].includes(locale)) {
        response.writeHead(400).end();
        return;
    }

    if (pathname === '/store/api/content/blog-posts') {
        if (searchParams.get('active') !== '1' || request.headers.origin !== 'https://storefront.test') {
            response.writeHead(400).end();
            return;
        }

        const slug = searchParams.get('slug');
        response.writeHead(200, {'Content-Type': 'application/ld+json'});
        response.end(JSON.stringify({member: !slug || slug === post.slug[locale] ? [post] : []}));
        return;
    }

    if (pathname === '/store/api/catalog/product-categories') {
        response.writeHead(200, {'Content-Type': 'application/vnd.api+json'});
        response.end(JSON.stringify({data: []}));
        return;
    }

    if (pathname !== '/store/api/catalog/products') {
        response.writeHead(404).end();
        return;
    }

    const products = existsSync('/tmp/catalog-empty') ? [] : [product];
    if (request.headers.accept === 'application/vnd.api+json') {
        const {latestProductPrice, ...attributes} = product;
        const price = {id: '1', type: 'ProductPrice'};
        const data = products.map(() => ({
            id: '1',
            type: 'Product',
            attributes,
            relationships: {latestProductPrice: {data: price}},
        }));
        response.writeHead(200, {'Content-Type': 'application/vnd.api+json'});
        response.end(JSON.stringify({
            data,
            included: products.length ? [{...price, attributes: latestProductPrice}] : [],
            meta: {totalItems: products.length},
        }));
        return;
    }

    response.writeHead(200, {'Content-Type': 'application/ld+json'});
    response.end(JSON.stringify({member: products}));
}).listen(3443, '0.0.0.0');
