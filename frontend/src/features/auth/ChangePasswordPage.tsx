import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { useChangePassword } from './api'

export function ChangePasswordPage() {
  const { t } = useTranslation()
  const change = useChangePassword()

  const schema = z
    .object({
      current_password: z.string().min(1),
      password: z.string().min(8, t('auth.password_min')),
      password_confirmation: z.string(),
    })
    .refine((v) => v.password === v.password_confirmation, {
      path: ['password_confirmation'],
      message: t('auth.password_mismatch'),
    })
  type FormValues = z.infer<typeof schema>

  const form = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: { current_password: '', password: '', password_confirmation: '' },
  })

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await change.mutateAsync(values)
      form.reset()
    } catch {
      form.setError('current_password', { message: t('auth.current_password_wrong') })
    }
  })

  return (
    <div className="mx-auto max-w-md space-y-4">
      <h1 className="text-2xl font-bold tracking-tight">{t('auth.change_password')}</h1>
      <Card>
        <CardHeader>
          <CardTitle className="text-base">{t('auth.change_password')}</CardTitle>
          <CardDescription>{t('auth.change_password_hint')}</CardDescription>
        </CardHeader>
        <CardContent>
          <form onSubmit={onSubmit} className="space-y-4" noValidate>
            <div className="space-y-2">
              <Label htmlFor="current_password">{t('auth.current_password')}</Label>
              <Input
                id="current_password"
                type="password"
                autoComplete="current-password"
                {...form.register('current_password')}
              />
              {form.formState.errors.current_password && (
                <p className="text-destructive text-sm">{form.formState.errors.current_password.message}</p>
              )}
            </div>
            <div className="space-y-2">
              <Label htmlFor="password">{t('auth.new_password')}</Label>
              <Input id="password" type="password" autoComplete="new-password" {...form.register('password')} />
              {form.formState.errors.password && (
                <p className="text-destructive text-sm">{form.formState.errors.password.message}</p>
              )}
            </div>
            <div className="space-y-2">
              <Label htmlFor="password_confirmation">{t('auth.confirm_password')}</Label>
              <Input
                id="password_confirmation"
                type="password"
                autoComplete="new-password"
                {...form.register('password_confirmation')}
              />
              {form.formState.errors.password_confirmation && (
                <p className="text-destructive text-sm">{form.formState.errors.password_confirmation.message}</p>
              )}
            </div>
            {change.isSuccess && (
              <div className="rounded-md bg-green-50 py-2 text-center text-sm font-medium text-green-700">
                {t('auth.password_changed')}
              </div>
            )}
            <Button type="submit" className="w-full" disabled={change.isPending}>
              {change.isPending ? t('auth.signing_in') : t('auth.change_password')}
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
