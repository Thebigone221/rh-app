import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

let echo: Echo<'reverb'> | null = null

export function useEcho(): Echo<'reverb'> | null {
  if (echo) return echo

  const key = import.meta.env.VITE_PUSHER_APP_KEY
  const enabled = import.meta.env.VITE_REVERB_ENABLED === 'true'
  if (!key || !enabled) return null

  try {
    ;(window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher

    echo = new Echo<'reverb'>({
      broadcaster: 'reverb',
      key,
      activityTimeout: 5000,
      pongTimeout: 3000,
      authorizer: (channel: { name: string }) => ({
        authorizeSocketId: (socketId: string, callback: (err: unknown, data?: unknown) => void) => {
          import('@/services/api').then(({ default: api }) => {
            api.post('/broadcasting/auth', {
              socket_id: socketId,
              channel_name: channel.name,
            }).then(res => callback(null, res.data)).catch(err => callback(err))
          }).catch(() => callback(new Error('API module indisponible')))
        },
      }) as never,
      wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
      wsPort: Number(import.meta.env.VITE_REVERB_PORT) || 8080,
      wssPort: Number(import.meta.env.VITE_REVERB_PORT) || 8080,
      forceTLS: (import.meta.env.VITE_REVERB_SCHEME || 'http') === 'https',
      enabledTransports: ['ws', 'wss'],
    })
  } catch (err) {
    console.error('Échec initialisation Echo, fallback polling', err)
    return null
  }

  return echo
}

export function destroyEcho() {
  if (echo) {
    echo.disconnect()
    echo = null
  }
}
