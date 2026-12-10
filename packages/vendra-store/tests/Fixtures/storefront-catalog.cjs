const {existsSync, readFileSync} = require('node:fs');
const {createServer} = require('node:https');

const product = {
    token: 'LIVE-ROSES',
    name: {en: 'Private API garden roses'},
    description: {en: 'Product served by the integration backend.'},
    inStock: true,
    latestProductPrice: {amount: 59, currency: 'USD'},
};

createServer({
    cert: readFileSync('/fixture/catalog.pem'),
    key: readFileSync('/fixture/catalog-key.pem'),
}, (request, response) => {
    const {pathname} = new URL(request.url, 'https://catalog.test');

    if (request.headers.origin !== 'https://storefront.test' || request.headers['accept-language'] !== 'en') {
        response.writeHead(400).end();
        return;
    }

    if (pathname !== '/store/api/catalog/products' && pathname !== '/store/api/catalog/product-categories') {
        response.writeHead(404).end();
        return;
    }

    const products = pathname.endsWith('/products') && !existsSync('/tmp/catalog-empty') ? [product] : [];
    response.writeHead(200, {'Content-Type': 'application/ld+json'});
    response.end(JSON.stringify({member: products}));
}).listen(3443, '0.0.0.0');
