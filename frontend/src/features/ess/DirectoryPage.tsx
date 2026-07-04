import { useState } from 'react'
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
}

function useDirectory(q: string) {
  return useQuery({
    queryKey: ['directory', q],
    queryFn: async () => (await api.get<{ data: DirectoryEntry[] }>('/ess/directory', { params: q ? { q } : {} })).data.data,
  })
}

const initials = (name: string) =>
  name.split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase()

export function DirectoryPage() {
  const { t } = useTranslation()
  const [q, setQ] = useState('')
  const { data: people = [] } = useDirectory(q)

  return (
    <div className="mx-auto max-w-2xl space-y-4 pb-8">
      <h1 className="text-2xl font-bold tracking-tight">{t('directory.title')}</h1>
      <Input placeholder={t('directory.search')} value={q} onChange={(e) => setQ(e.target.value)} />

      <div className="grid gap-2 sm:grid-cols-2">
        {people.length === 0 ? (
          <p className="text-muted-foreground text-sm">{t('common.empty')}</p>
        ) : (
          people.map((p) => (
            <Card key={p.id}>
              <CardContent className="flex items-center gap-3 py-3">
                <div className="bg-primary/10 text-primary flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold">
                  {initials(p.full_name)}
                </div>
                <div className="min-w-0">
                  <p className="truncate font-medium">{p.full_name}</p>
                  <p className="text-muted-foreground truncate text-xs">
                    {[p.position, p.department].filter(Boolean).join(' · ') || '—'}
                  </p>
                  <p className="text-muted-foreground truncate text-xs">{[p.email, p.phone].filter(Boolean).join(' · ')}</p>
                </div>
              </CardContent>
            </Card>
          ))
        )}
      </div>
    </div>
  )
}
