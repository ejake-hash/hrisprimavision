import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import { Card, CardContent } from '@/components/ui/card'
import { Input } from '@/components/ui/input'

type DirectoryEntry = {
  id: number
  employee_number: string
  full_name: string
  email: string | null
  phone: string | null
  department: string | null
  position: string | null
  branch: string | null
  photo_url: string | null
  almamater: string | null
  social: Record<string, string>
}

function useDirectory(q: string) {
  return useQuery({
    queryKey: ['directory', q],
    queryFn: async () => (await api.get<{ data: DirectoryEntry[] }>('/ess/directory', { params: q ? { q } : {} })).data.data,
  })
}

const initials = (name: string) =>
  name.split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase()

/** Human label for a social platform key. */
const SOCIAL_LABEL: Record<string, string> = {
  instagram: 'Instagram',
  linkedin: 'LinkedIn',
  twitter: 'X',
  facebook: 'Facebook',
  tiktok: 'TikTok',
  github: 'GitHub',
  website: 'Website',
}

/** Turn a stored handle/URL into a clickable href per platform. */
function socialHref(platform: string, value: string): string {
  const v = value.trim()
  if (/^https?:\/\//i.test(v)) return v
  const handle = v.replace(/^@/, '')
  switch (platform) {
    case 'instagram':
      return `https://instagram.com/${handle}`
    case 'twitter':
      return `https://twitter.com/${handle}`
    case 'tiktok':
      return `https://tiktok.com/@${handle}`
    case 'github':
      return `https://github.com/${handle}`
    case 'facebook':
      return `https://facebook.com/${handle}`
    case 'linkedin':
      return `https://linkedin.com/${handle.startsWith('in/') || handle.startsWith('company/') ? handle : `in/${handle}`}`
    default:
      return `https://${v}`
  }
}

function Avatar({ person, size }: { person: DirectoryEntry; size: 'sm' | 'lg' }) {
  const dim = size === 'lg' ? 'h-20 w-20 text-2xl' : 'h-10 w-10 text-sm'
  if (person.photo_url) {
    return <img src={person.photo_url} alt={person.full_name} className={`${dim} shrink-0 rounded-full object-cover`} />
  }
  return (
    <div className={`${dim} bg-primary/10 text-primary flex shrink-0 items-center justify-center rounded-full font-semibold`}>
      {initials(person.full_name)}
    </div>
  )
}

function DetailRow({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div className="grid grid-cols-3 gap-3 py-2 text-sm">
      <dt className="text-muted-foreground">{label}</dt>
      <dd className="col-span-2 font-medium break-words">{children}</dd>
    </div>
  )
}

function ProfileModal({ person, onClose }: { person: DirectoryEntry; onClose: () => void }) {
  const { t } = useTranslation()

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && onClose()
    document.addEventListener('keydown', onKey)
    document.body.style.overflow = 'hidden'
    return () => {
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = ''
    }
  }, [onClose])

  const socials = Object.entries(person.social ?? {})

  return (
    <div
      className="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 sm:items-center sm:p-4"
      role="dialog"
      aria-modal="true"
      aria-label={person.full_name}
      onClick={onClose}
    >
      <div
        className="bg-card max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-2xl shadow-xl sm:rounded-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-center gap-4 border-b p-6">
          <Avatar person={person} size="lg" />
          <div className="min-w-0">
            <h2 className="truncate text-xl font-bold tracking-tight">{person.full_name}</h2>
            <p className="text-muted-foreground truncate text-sm">
              {[person.position, person.department].filter(Boolean).join(' · ') || '—'}
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label={t('directory.close')}
            className="text-muted-foreground hover:bg-muted ml-auto shrink-0 rounded-md p-2 text-lg leading-none"
          >
            ✕
          </button>
        </div>

        <dl className="divide-y px-6 py-2">
          <DetailRow label={t('directory.employee_number')}>{person.employee_number || '—'}</DetailRow>
          <DetailRow label={t('directory.position')}>{person.position || '—'}</DetailRow>
          <DetailRow label={t('directory.department')}>{person.department || '—'}</DetailRow>
          <DetailRow label={t('directory.branch')}>{person.branch || '—'}</DetailRow>
          <DetailRow label={t('directory.phone')}>
            {person.phone ? <a className="text-primary hover:underline" href={`tel:${person.phone}`}>{person.phone}</a> : '—'}
          </DetailRow>
          <DetailRow label={t('directory.email')}>
            {person.email ? <a className="text-primary hover:underline" href={`mailto:${person.email}`}>{person.email}</a> : '—'}
          </DetailRow>
          <DetailRow label={t('directory.almamater')}>{person.almamater || '—'}</DetailRow>
          <DetailRow label={t('directory.social')}>
            {socials.length === 0 ? (
              '—'
            ) : (
              <div className="flex flex-wrap gap-2">
                {socials.map(([platform, value]) => (
                  <a
                    key={platform}
                    href={socialHref(platform, value)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="bg-muted hover:bg-primary/10 hover:text-primary rounded-full px-3 py-1 text-xs font-medium"
                  >
                    {SOCIAL_LABEL[platform] ?? platform}
                  </a>
                ))}
              </div>
            )}
          </DetailRow>
        </dl>
      </div>
    </div>
  )
}

export function DirectoryPage() {
  const { t } = useTranslation()
  const [q, setQ] = useState('')
  const [selected, setSelected] = useState<DirectoryEntry | null>(null)
  const { data: people = [] } = useDirectory(q)

  return (
    <div className="mx-auto max-w-2xl space-y-6 pb-8">
      <h1 className="text-2xl font-bold tracking-tight">{t('directory.title')}</h1>
      <Input placeholder={t('directory.search')} value={q} onChange={(e) => setQ(e.target.value)} />

      <div className="grid gap-2 sm:grid-cols-2">
        {people.length === 0 ? (
          <p className="text-muted-foreground text-sm">{t('common.empty')}</p>
        ) : (
          people.map((p) => (
            <Card key={p.id}>
              <CardContent className="p-0">
                <button
                  type="button"
                  onClick={() => setSelected(p)}
                  className="hover:bg-muted/50 flex w-full items-center gap-3 rounded-lg px-3 py-3 text-left transition-colors"
                >
                  <Avatar person={p} size="sm" />
                  <div className="min-w-0">
                    <p className="truncate font-medium">{p.full_name}</p>
                    <p className="text-muted-foreground truncate text-xs">
                      {[p.position, p.department].filter(Boolean).join(' · ') || '—'}
                    </p>
                    <p className="text-muted-foreground truncate text-xs">{[p.email, p.phone].filter(Boolean).join(' · ')}</p>
                  </div>
                </button>
              </CardContent>
            </Card>
          ))
        )}
      </div>

      {selected && <ProfileModal person={selected} onClose={() => setSelected(null)} />}
    </div>
  )
}
