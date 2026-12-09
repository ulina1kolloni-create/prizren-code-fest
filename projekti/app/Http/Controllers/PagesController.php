<?php

namespace App\Http\Controllers;

use App\Models\Lawyer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PagesController extends Controller
{
    public function specializations(): View
    {
        return view('pages.specializations', [
            'categories' => DirectoryController::categories(),
            'featuredLawyers' => Lawyer::homepageFeatured(),
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function questionnaire(): View
    {
        $answers = session('questionnaire_answers', []);

        return view('pages.questionnaire', [
            'answers' => $answers,
            'categories' => DirectoryController::categories(),
        ]);
    }

    public function questionnaireResults(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'legal_need' => ['nullable', 'string', 'max:100'],
            'urgency' => ['nullable', 'in:immediate,soon,not-urgent'],
            'location' => ['nullable', 'string', 'max:100'],
            'matters' => ['nullable', 'array'],
            'matters.*' => ['nullable', 'string'],
        ]);

        $categories = DirectoryController::categories();
        $scores = array_fill_keys(array_column($categories, 'name'), 0);

        $keywords = [
            'Criminal Law' => ['crime', 'charge', 'court', 'arrest', 'misdemeanor', 'offense', 'penalty'],
            'Family and Divorce Law' => ['family', 'divorce', 'custody', 'child', 'marriage', 'domestic'],
            'Property and Real Estate Law' => ['house', 'property', 'lease', 'real estate', 'home', 'mortgage'],
            'Business and Corporate Law' => ['business', 'company', 'contract', 'startup', 'corporate', 'partnership'],
            'Employment and Labor Law' => ['job', 'workplace', 'employment', 'termination', 'harassment', 'wage'],
            'Immigration Law' => ['visa', 'residency', 'citizenship', 'immigration', 'migration', 'passport'],
            'Personal Injury Law' => ['injury', 'accident', 'medical', 'negligence', 'damages', 'claim'],
            'Civil Disputes' => ['dispute', 'debts', 'civil', 'agreement', 'claim', 'conflict'],
            'Inheritance and Estate Law' => ['estate', 'inheritance', 'will', 'probate', 'family property', 'beneficiary'],
            'Contract Law' => ['contract', 'agreement', 'terms', 'supplier', 'service', 'consulting'],
        ];

        $inputText = strtolower(trim((string) ($data['legal_need'] ?? '')));
        foreach ($scores as $category => $score) {
            $scores[$category] = (int) collect($keywords[$category] ?? [])->reduce(
                fn ($carry, $keyword) => $carry + (str_contains($inputText, $keyword) ? 2 : 0),
                0,
            );
        }

        $selected = $data['matters'] ?? [];
        foreach ($selected as $matter) {
            foreach ($scores as $category => $score) {
                if (str_contains(strtolower((string) $category), strtolower((string) $matter))) {
                    $scores[$category] += 2;
                }
            }
        }

        $maxScore = $scores === [] ? 0 : max($scores);
        $recommendations = collect($scores)
            ->sortDesc()
            ->take(3)
            ->mapWithKeys(fn ($score, $category) => [$category => $score])
            ->all();

        $request->session()->put('questionnaire_answers', [
            'legal_need' => $data['legal_need'] ?? '',
            'urgency' => $data['urgency'] ?? '',
            'location' => $data['location'] ?? '',
            'matters' => $selected,
            'recommendations' => $recommendations,
            'max_score' => $maxScore,
        ]);

        return redirect()->route('questionnaire')->with('status', __('app.questionnaire.saved'));
    }
}
