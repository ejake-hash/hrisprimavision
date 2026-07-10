import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Eye, EyeOff } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useLogin } from './api'

const schema = z.object({
  email: z.string().email(),
  password: z.string().min(1),
})

type FormValues = z.infer<typeof schema>

export function LoginPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const login = useLogin()
  const [showPassword, setShowPassword] = useState(false)

  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: { email: '', password: '' },
  })

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await login.mutateAsync(values)
      navigate('/', { replace: true })
    } catch {
      form.setError('email', { message: t('auth.invalid_credentials') })
    }
  })

  return (
    <div className="bg-background relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
      {/* Decorative cloud/blue background */}
      <div className="pointer-events-none absolute inset-0" aria-hidden="true">
        <div className="bg-accent/70 absolute -top-24 -left-24 h-96 w-96 rounded-full blur-3xl" />
        <div className="bg-secondary/60 absolute -right-24 -bottom-24 h-[28rem] w-[28rem] rounded-full blur-3xl" />
        <svg className="text-accent absolute right-[8%] top-[14%] hidden h-40 w-56 opacity-70 lg:block" viewBox="0 0 240 180" fill="none">
          <circle cx="186" cy="60" r="30" fill="#FCE7A8" opacity="0.5" />
          <path d="M60 120a26 26 0 0 1 3-51.8A34 34 0 0 1 128 82a24 24 0 0 1 13 46z" fill="currentColor" />
          <path d="M150 132a20 20 0 0 1 2.4-39.9A26 26 0 0 1 203 104a18 18 0 0 1 9 35z" fill="currentColor" opacity="0.6" />
        </svg>
      </div>

      {/* Login card */}
      <div className="bg-card border-border relative z-10 w-full max-w-md rounded-2xl border p-7 shadow-[0_2px_4px_rgba(22,40,61,0.05),0_24px_48px_rgba(30,90,160,0.10)]">
        <div className="relative flex flex-col items-center">
          {/* Spotlight glow behind the logo */}
          <div
            className="bg-primary/20 pointer-events-none absolute top-1/2 left-1/2 h-52 w-52 -translate-x-1/2 -translate-y-1/2 rounded-full blur-3xl"
            aria-hidden="true"
          />
          <img
            src="/brand/rekamabsen-lockup.png"
            alt={t('app.name')}
            className="relative h-20 w-auto max-w-full dark:hidden"
          />
          <img
            src="/brand/rekamabsen-lockup-white.png"
            alt={t('app.name')}
            className="relative hidden h-20 w-auto max-w-full dark:block"
          />
        </div>

        <div className="mt-6 mb-5">
          <h2 className="text-lg font-semibold tracking-tight">{t('auth.welcome_back')}</h2>
          <p className="text-muted-foreground text-sm">{t('auth.welcome_sub')}</p>
        </div>

        <form onSubmit={onSubmit} className="space-y-4" noValidate>
          <div className="space-y-1.5">
            <Label htmlFor="email">{t('auth.email')}</Label>
            <Input id="email" type="email" autoComplete="email" placeholder="nama@perusahaan.id" {...form.register('email')} />
            {form.formState.errors.email && (
              <p className="text-destructive text-sm">{form.formState.errors.email.message}</p>
            )}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="password">{t('auth.password')}</Label>
            <div className="relative">
              <Input
                id="password"
                type={showPassword ? 'text' : 'password'}
                autoComplete="current-password"
                className="pr-10"
                {...form.register('password')}
              />
              <button
                type="button"
                onClick={() => setShowPassword((v) => !v)}
                className="text-muted-foreground/70 hover:text-foreground absolute inset-y-0 right-0 grid w-10 place-items-center"
                aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
              >
                {showPassword ? <EyeOff className="h-[18px] w-[18px]" /> : <Eye className="h-[18px] w-[18px]" />}
              </button>
            </div>
          </div>
          <Button type="submit" className="mt-1 h-11 w-full" disabled={login.isPending}>
            {login.isPending ? t('auth.signing_in') : t('auth.sign_in')}
          </Button>
        </form>
      </div>

      {/* Footer watermark */}
      <footer className="relative z-10 mt-8 flex items-center justify-center gap-2 text-[11px] text-muted-foreground/60">
        <span>Powered by</span>
        <img src="/brand/KSN_Logo.png" alt="Karya Sistem Nusantara" className="h-4 w-auto opacity-55 dark:hidden" />
        <img src="/brand/KSN_Putih.png" alt="Karya Sistem Nusantara" className="hidden h-4 w-auto opacity-70 dark:block" />
      </footer>
    </div>
  )
}
