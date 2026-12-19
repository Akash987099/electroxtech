const CACHE_NAME = 'heaven-pos-v1';

const APP_SHELL = [
    '/',
    '/public/images/pwa/icon-192.png',
    '/public/images/pwa/icon-512.png'
];


/*
|--------------------------------------------------------------------------
| INSTALL
|--------------------------------------------------------------------------
*/

self.addEventListener('install', function (event) {

    event.waitUntil(

        caches.open(CACHE_NAME)
            .then(function (cache) {

                return cache.addAll(APP_SHELL);

            })
            .then(function () {

                return self.skipWaiting();

            })

    );

});


/*
|--------------------------------------------------------------------------
| ACTIVATE
|--------------------------------------------------------------------------
*/

self.addEventListener('activate', function (event) {

    event.waitUntil(

        caches.keys()
            .then(function (cacheNames) {

                return Promise.all(

                    cacheNames
                        .filter(function (cacheName) {

                            return cacheName !== CACHE_NAME;

                        })
                        .map(function (cacheName) {

                            return caches.delete(cacheName);

                        })

                );

            })
            .then(function () {

                return self.clients.claim();

            })

    );

});


/*
|--------------------------------------------------------------------------
| FETCH
|--------------------------------------------------------------------------
*/

self.addEventListener('fetch', function (event) {

    const request = event.request;


    // Only GET requests
    if (request.method !== 'GET') {
        return;
    }


    /*
    |--------------------------------------------------------------------------
    | Don't cache POS dynamic pages
    |--------------------------------------------------------------------------
    |
    | Login, orders, payment and bills should always come
    | from the server.
    |
    */

    const url = new URL(request.url);

    if (
        url.pathname.startsWith('/pos/')
    ) {

        event.respondWith(

            fetch(request)
                .catch(function () {

                    return caches.match(request);

                })

        );

        return;
    }


    /*
    |--------------------------------------------------------------------------
    | Normal GET requests
    |--------------------------------------------------------------------------
    */

    event.respondWith(

        fetch(request)

            .then(function (response) {

                if (
                    response &&
                    response.status === 200 &&
                    response.type === 'basic'
                ) {

                    const responseClone = response.clone();

                    caches.open(CACHE_NAME)
                        .then(function (cache) {

                            cache.put(
                                request,
                                responseClone
                            );

                        });

                }

                return response;

            })

            .catch(function () {

                return caches.match(request);

            })

    );

});