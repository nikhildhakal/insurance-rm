<?php

namespace App\Services;

class PaginationService
{
    /**
     * Paginate a query builder with `per_page` from request and preserve query string.
     */
    public function paginate($query, int $defaultPerPage = 20)
    {
        $perPage = max(1, (int) request()->query('per_page', $defaultPerPage));
        return $query->paginate($perPage)->withQueryString();
    }
}
