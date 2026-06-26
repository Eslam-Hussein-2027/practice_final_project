<?php

namespace App\Services;

use App\Models\ProviderProfile;
use Illuminate\Pagination\LengthAwarePaginator;

class ProviderSearchService
{
    public function search(array $filters): LengthAwarePaginator
    {
        $query = ProviderProfile::query()
            ->with(['user', 'category'])
            ->where('status', 'approved')
            ->whereHas('user', fn ($q) => $q->where('status', 'active'));

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('headline', 'like', $term)
                    ->orWhere('bio', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        if (isset($filters['min_rating'])) {
            $query->where('rating_avg', '>=', $filters['min_rating']);
        }

        match ($filters['sort'] ?? 'rating') {
            'newest' => $query->latest(),
            default => $query->orderByDesc('rating_avg'),
        };

        return $query->paginate(9);
    }
}
