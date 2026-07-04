import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useMarkRead, useNotifications, useUnreadCount } from './api'
import { cn } from '@/lib/utils'

export function NotificationBell() {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const ref = useRef<HTMLDivElement>(null)
  const { data: unread = 0 } = useUnreadCount()
  const { data: items = [] } = useNotifications()
  const markRead = useMarkRead()

  useEffect(() => {
    const onClick = (e: MouseEvent) => {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', onClick)
    return () => document.removeEventListener('mousedown', onClick)
  }, [])

  return (
    <div className="relative" ref={ref}>
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        className="relative rounded-md p-2 hover:bg-muted"
        aria-label={t('ess.notifications')}
      >
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
          <path d="M13.73 21a2 2 0 0 1-3.46 0" />
        </svg>
        {unread > 0 && (
          <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-semibold text-white">
            {unread > 9 ? '9+' : unread}
          </span>
        )}
      </button>

      {open && (
        <div className="absolute right-0 z-50 mt-2 w-80 rounded-md border bg-background shadow-lg">
          <div className="flex items-center justify-between border-b px-3 py-2">
            <span className="text-sm font-semibold">{t('ess.notifications')}</span>
            {unread > 0 && (
              <button className="text-xs text-muted-foreground hover:text-foreground" onClick={() => markRead.mutate('all')}>
                {t('ess.mark_all_read')}
              </button>
            )}
          </div>
          <div className="max-h-96 overflow-y-auto">
            {items.length === 0 ? (
              <p className="text-muted-foreground px-3 py-6 text-center text-sm">{t('ess.no_notifications')}</p>
            ) : (
              items.map((n) => (
                <button
                  key={n.id}
                  onClick={() => !n.read_at && markRead.mutate(n.id)}
                  className={cn('block w-full border-b px-3 py-2 text-left last:border-0 hover:bg-muted', !n.read_at && 'bg-muted/40')}
                >
                  <div className="flex items-start gap-2">
                    {!n.read_at && <span className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-blue-500" />}
                    <div className={cn('min-w-0 flex-1', n.read_at && 'pl-4')}>
                      <p className="truncate text-sm font-medium">{n.title}</p>
                      {n.body && <p className="text-muted-foreground truncate text-xs">{n.body}</p>}
                      <p className="text-muted-foreground text-[10px]">{new Date(n.created_at).toLocaleString('id-ID')}</p>
                    </div>
                  </div>
                </button>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  )
}
