import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { providersApi } from '../api/providers'
import ProviderCard from '../components/ProviderCard'
import Button from '../components/ui/Button'

export default function Home() {
  const navigate = useNavigate()
  const [q, setQ] = useState('')
  const { data } = useQuery({ queryKey: ['providers', { sort: 'rating' }], queryFn: () => providersApi.list({ sort: 'rating' }) })
  const featured = (data?.items || []).slice(0, 6)

  return (
    <div className="space-y-8">
      <section className="rounded-2xl bg-teal p-10 text-center text-white">
        <h1 className="text-3xl font-bold">ابحث عن أفضل الحِرفيين في ليبيا</h1>
        <p className="mt-2 opacity-90">سبّاكة، كهرباء، نجارة والمزيد</p>
        <form onSubmit={(e) => { e.preventDefault(); navigate(`/search?q=${encodeURIComponent(q)}`) }} className="mx-auto mt-5 flex max-w-md gap-2">
          <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="ماذا تحتاج؟" className="flex-1 rounded-lg px-3 py-2 text-ink" />
          <Button variant="gold" type="submit">بحث</Button>
        </form>
      </section>
      <section>
        <h2 className="mb-4 text-xl font-bold">حِرفيون مميّزون</h2>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {featured.map((p) => <ProviderCard key={p.id} provider={p} />)}
        </div>
      </section>
    </div>
  )
}
