<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecommendationRequest;
use App\Services\RecommendationService;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    public function __construct(private readonly RecommendationService $recommendationService)
    {
    }

    public function index(RecommendationRequest $request): View
    {
        $user = $request->user();
        abort_unless($user->isFreelancer(), 403);

        $validated = $request->validated();
        $minScore  = isset($validated['min_score']) && $validated['min_score'] !== ''
            ? (float) $validated['min_score']
            : null;

        $result          = $this->recommendationService->recommendForFreelancer($user, $minScore);
        $hasSkills       = $result['has_skills'];
        $totalCandidates = $result['total_candidates'];
        $recommendations = $result['recommendations'];
        $weights         = config('skillbridge.recommendation_weights');

        return view('recommendations.index', compact(
            'hasSkills',
            'totalCandidates',
            'recommendations',
            'minScore',
            'weights',
        ));
    }
}
