self.addEventListener('push', function (event) {
  console.log('[Service Worker] Push Received.');
  if (!event.data) {
    console.log('[Service Worker] Push event has no data.');
    return;
  }

  try {
    const payload = event.data.json();
    console.log('[Service Worker] Push Payload:', payload);

    const title = payload.title || 'Notification';
    const options = {
      body: payload.message || payload.body || '',
      icon: payload.icon || '/favicon.ico',
      badge: '/favicon.ico',
      data: payload
    };

    event.waitUntil(
      self.registration.showNotification(title, options)
    );
  } catch (e) {
    console.error('[Service Worker] Error parsing push data:', e);
    // Fallback to text
    const text = event.data.text();
    event.waitUntil(
      self.registration.showNotification('Notification', {
        body: text,
        icon: '/favicon.ico',
        badge: '/favicon.ico'
      })
    );
  }
});

self.addEventListener('notificationclick', function (event) {
  console.log('[Service Worker] Notification click Received.');
  event.notification.close();

  const payload = event.notification.data || {};
  const urlToOpen = new URL(payload.url || '/', self.location.origin).href;

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
      // Check if there is already a window open with this URL
      for (let i = 0; i < windowClients.length; i++) {
        const client = windowClients[i];
        if (client.url === urlToOpen && 'focus' in client) {
          return client.focus();
        }
      }
      // Otherwise open a new window
      if (clients.openWindow) {
        return clients.openWindow(urlToOpen);
      }
    })
  );
});
