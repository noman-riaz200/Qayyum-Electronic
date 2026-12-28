<?php

namespace App\Http\Controllers;

use App\Services\CustomerSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function suggest(Request $request, CustomerSearchService $search): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        return response()->json([
            'results' => $query === '' ? [] : $search->suggest($query, 10),
        ]);
    }

    public function index(Request $request, CustomerSearchService $search): View
    {
        $query = trim((string) $request->query('q', ''));
        $filters = [
            'balance' => $request->query('balance'),
            'sales' => $request->query('sales'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ];

        $results = $query === ''
            ? null
            : $search->paginate($query, $filters);

        return view('search.index', compact('query', 'filters', 'results'));
    }
}
