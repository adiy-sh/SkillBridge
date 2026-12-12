<?php

namespace App\Services;

use App\Models\UserSkill;
use Illuminate\Support\Collection;

class ScoringHelper
{
    /**
     * Compute weighted skill overlap ratio (0.0–1.0) and count of matched skills.
     *
     * For each required skill on the project, credit = min(1.0, proficiency / target_proficiency),
     * averaged across all required skills so missing skills pull the ratio down.
     *
     * @param  Collection<int, \App\Models\Skill>  $requiredSkills  keyed by skill id
     * @param  Collection<int, UserSkill>          $userSkillsBySkillId  keyed by skill_id
     * @return array{ratio: float, matched_count: int}
     */
    public function skillOverlap(Collection $requiredSkills, Collection $userSkillsBySkillId): array
    {
        if ($requiredSkills->isEmpty()) {
            return ['ratio' => 0.0, 'matched_count' => 0];
        }

        $sum     = 0.0;
        $matched = 0;

        foreach ($requiredSkills as $skillId => $skill) {
            $userSkill = $userSkillsBySkillId->get($skillId);
            if (! $userSkill) {
                continue;
            }
            $matched++;
            $target = max(1, (int) ($skill->pivot->min_proficiency ?? 3));
            $sum += min(1.0, $userSkill->proficiency / $target);
        }

        return [
            'ratio'         => $sum / $requiredSkills->count(),
            'matched_count' => $matched,
        ];
    }

    /**
     * Compare years_experience against target years for the project's experience_level.
     * Shared by MatchingService (F1) and RecommendationService (F2).
     */
    public function experienceFit(int $yearsExperience, ?string $experienceLevel): float
    {
        $targetYears = match ($experienceLevel) {
            'junior' => 1,
            'mid'    => 3,
            'senior' => 5,
            default  => 2,
        };

        return min(1.0, $yearsExperience / $targetYears);
    }
}
