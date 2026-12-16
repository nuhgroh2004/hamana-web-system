/* Service worker: notifikasi Web Push Hamana. */
self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function (event) {
    var data = {};
    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            data = { body: event.data.text() };
        }
    }

    var options = {
        body: data.body || '',
        icon: data.icon || '/assets/logo-hamana-works.png',
        badge: data.badge || '/assets/logo-hamana-works.png',
        data: data.data || {},
    };

    event.waitUntil(self.registration.showNotification(data.title || 'Hamana', options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    var url = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windows) {
            for (var i = 0; i < windows.length; i++) {
                var win = windows[i];
                if ('focus' in win && 'navigate' in win) {
                    return win.navigate(url).then(function (client) {
                        return client.focus();
                    });
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});
