import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useCourses, useCreateCourse, useEnroll, useEnrollments, useUpdateProgress } from './api'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useCan } from '@/lib/can'
import { Badge } from '@/components/ui/badge'

export function LearningPage() {
  const { t } = useTranslation()
  const { data: courses = [] } = useCourses()
  const { data: enrollments = [] } = useEnrollments()
  const createCourse = useCreateCourse()
  const enroll = useEnroll()
  const updateProgress = useUpdateProgress()
  const canManage = useCan('learning.manage')

  const [course, setCourse] = useState({ title: '', description: '', is_mandatory: false })
  const enrolledCourseIds = new Set(enrollments.map((e) => e.course_id))

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold tracking-tight">{t('learning.title')}</h1>

      {canManage && (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">{t('learning.new_course')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form
              className="flex flex-wrap items-end gap-3"
              onSubmit={(e) => {
                e.preventDefault()
                if (!course.title.trim()) return
                createCourse.mutate(course, { onSuccess: () => setCourse({ title: '', description: '', is_mandatory: false }) })
              }}
            >
              <div className="space-y-1">
                <Label>{t('learning.course_title')}</Label>
                <Input className="w-full sm:w-64" value={course.title} onChange={(e) => setCourse({ ...course, title: e.target.value })} />
              </div>
              <label className="flex items-center gap-1 text-sm">
                <input type="checkbox" checked={course.is_mandatory} onChange={(e) => setCourse({ ...course, is_mandatory: e.target.checked })} />
                {t('learning.mandatory')}
              </label>
              <Button type="submit" disabled={createCourse.isPending}>
                {t('learning.add')}
              </Button>
            </form>
          </CardContent>
        </Card>
      )}

      <div className="grid gap-4 lg:grid-cols-2">
        <div className="space-y-3">
          <h2 className="font-semibold">{t('learning.catalog')}</h2>
          {courses.length === 0 && <p className="text-muted-foreground text-sm">{t('common.empty')}</p>}
          {courses.map((c) => (
            <Card key={c.id}>
              <CardContent className="flex items-center justify-between py-4">
                <div>
                  <p className="font-medium">
                    {c.title}
                    {c.is_mandatory && <Badge variant="destructive" className="ml-2">{t('learning.mandatory')}</Badge>}
                  </p>
                  {c.description && <p className="text-muted-foreground text-xs">{c.description}</p>}
                </div>
                <Button size="sm" variant="outline" disabled={enroll.isPending || enrolledCourseIds.has(c.id)} onClick={() => enroll.mutate(c.id)}>
                  {enrolledCourseIds.has(c.id) ? t('learning.enrolled') : t('learning.enroll')}
                </Button>
              </CardContent>
            </Card>
          ))}
        </div>

        <div className="space-y-3">
          <h2 className="font-semibold">{t('learning.my_courses')}</h2>
          {enrollments.length === 0 && <p className="text-muted-foreground text-sm">{t('common.empty')}</p>}
          {enrollments.map((e) => (
            <Card key={e.id}>
              <CardContent className="space-y-2 py-4">
                <div className="flex items-center justify-between text-sm">
                  <span className="font-medium">{e.course?.title ?? `#${e.course_id}`}</span>
                  <span className="text-muted-foreground">{Math.round(Number(e.progress))}%</span>
                </div>
                <input
                  type="range"
                  min={0}
                  max={100}
                  defaultValue={Math.round(Number(e.progress))}
                  className="w-full"
                  onMouseUp={(ev) => updateProgress.mutate({ id: e.id, progress: Number((ev.target as HTMLInputElement).value) })}
                  onTouchEnd={(ev) => updateProgress.mutate({ id: e.id, progress: Number((ev.target as HTMLInputElement).value) })}
                />
                {e.completed_at && (
                  <p className="text-xs text-green-700">🎓 {t('learning.completed')} — {t('learning.certificate_issued')}</p>
                )}
              </CardContent>
            </Card>
          ))}
        </div>
      </div>
    </div>
  )
}
