import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { providersApi } from '../api/providers'
import ProviderCard from '../components/ProviderCard'
import Field from '../components/ui/Field'
import Button from '../components/ui/Button'
import Spinner from '../components/ui/Spinner'

export default function Search() {
  const [searchParams] = useSearchParams()
  const { data: categories = [] } = useQuery({ queryKey: ['categories'], queryFn: providersApi.categories })
  const [filters, setFilters] = useState({
    q: searchParams.get('q') || '',
    category_id: searchParams.get('category_id') || '',
    city: '',
    min_rating: '',
    sort: 'rating',
    page: 1,
  })

  const params = Object.fromEntries(Object.entries(filters).filter(([, v]) => v !== '' && v != null))
  const { data, isLoading } = useQuery({ queryKey: ['providers', params], queryFn: () => providersApi.list(params) })
  const items = data?.items || []
  const meta = data?.meta

  const set = (k) => (e) => setFilters({ ...filters, [k]: e.target.value, page: 1 })

  return (
    <div className="grid gap-6 md:grid-cols-[260px_1fr]">
      <aside className="space-y-4 rounded-xl bg-white p-4 shadow">
        <Field label="بحث" value={filters.q} onChange={set('q')} />
        <Field as="select" label="التصنيف" value={filters.category_id} onChange={set('category_id')}>
          <option value="">الكل</option>
          {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </Field>
        <Field label="المدينة" value={filters.city} onChange={set('city')} />
        <Field as="select" label="أقل تقييم" value={filters.min_rating} onChange={set('min_rating')}>
          <option value="">أي</option>
          <option value="3">3+</option>
          <option value="4">4+</option>
          <option value="4.5">4.5+</option>
        </Field>
        <Field as="select" label="ترتيب" value={filters.sort} onChange={set('sort')}>
          <option value="rating">الأعلى تقييماً</option>
          <option value="newest">الأحدث</option>
        </Field>
      </aside>
      <section>
        {isLoading ? <Spinner /> : items.length === 0 ? (
          <p className="rounded-xl bg-white p-8 text-center text-gray-500 shadow">لا توجد نتائج مطابقة</p>
        ) : (
          <div className="grid gap-4 sm:grid-cols-2">
            {items.map((p) => <ProviderCard key={p.id} provider={p} />)}
          </div>
        )}
        {meta && meta.last_page > 1 && (
          <div className="mt-6 flex justify-center gap-2">
            <Button variant="ghost" disabled={filters.page <= 1} onClick={() => setFilters({ ...filters, page: filters.page - 1 })}>السابق</Button>
            <span className="px-3 py-2 text-sm">{meta.current_page} / {meta.last_page}</span>
            <Button variant="ghost" disabled={filters.page >= meta.last_page} onClick={() => setFilters({ ...filters, page: filters.page + 1 })}>التالي</Button>
          </div>
        )}
      </section>
    </div>
  )
}
