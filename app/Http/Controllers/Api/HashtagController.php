<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hashtag;
use Illuminate\Http\Request;

class HashtagController extends Controller
{
    /**
     * Hashtags les plus utilisés (page Découvrir).
     */
    public function trending(Request $request)
    {
        $hashtags = Hashtag::query()
            ->where('usage_count', '>', 0)
            ->orderByDesc('usage_count')
            ->limit(min((int) $request->query('limit', 20), 50))
            ->get(['name', 'usage_count']);

        return response()->json(['data' => $hashtags]);
    }
}
