<?php

namespace App\Http\Controllers;

use App\Models\Lawyer;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function home(): View|RedirectResponse
    {
        if (auth()->check() && auth()->user()->role === 'lawyer') {
            return redirect()->route('lawyer.dashboard');
        }
        if (auth()->check() && in_array(auth()->user()->role, ['super_admin', 'admin', 'moderator'], true)) {
            return redirect()->route('admin.dashboard');
        }

        $featuredLawyers = Lawyer::homepageFeatured();

        return view('home', [
            'categories' => self::categories(),
            'featuredLawyers' => $featuredLawyers,
        ]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->role === 'lawyer') {
            return redirect()->route('lawyer.dashboard');
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'specialization' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'language' => ['nullable', 'string', 'max:60'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sort' => ['nullable', 'in:relevance,experience,price'],
        ]);
        $searchTerms = array_values(array_diff(
            preg_split('/\s+/', mb_strtolower(trim($filters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            ['lawyer', 'lawyers', 'attorney', 'attorneys', 'law', 'legal'],
        ));

        $lawyers = Lawyer::query()
            ->publiclyVisible()
            ->when($searchTerms !== [], function ($query) use ($searchTerms) {
                foreach ($searchTerms as $term) {
                    $query->where(function ($query) use ($term) {
                        $query->where('name', 'like', "%{$term}%")
                            ->orWhere('title', 'like', "%{$term}%")
                            ->orWhere('specialization', 'like', "%{$term}%")
                            ->orWhere('summary', 'like', "%{$term}%")
                            ->orWhere('city', 'like', "%{$term}%");
                    });
                }
            })
            ->when($filters['specialization'] ?? null, fn ($query, $value) => $query->where('specialization', $value))
            ->when($filters['location'] ?? null, fn ($query, $value) => $query->where('city', 'like', "%{$value}%"))
            ->when(isset($filters['experience']), fn ($query) => $query->where('years_experience', '>=', $filters['experience']))
            ->when($filters['language'] ?? null, fn ($query, $value) => $query->whereJsonContains('languages', $value))
            ->when(isset($filters['max_price']), fn ($query) => $query->whereNotNull('consultation_fee')->where('consultation_fee', '<=', $filters['max_price']))
            ->when(($filters['sort'] ?? 'relevance') === 'relevance' && $searchTerms !== [], function ($query) use ($searchTerms) {
                $term = $searchTerms[0];
                $query->orderByRaw(
                    'CASE WHEN specialization LIKE ? THEN 0 WHEN title LIKE ? THEN 1 WHEN name LIKE ? THEN 2 ELSE 3 END',
                    ["%{$term}%", "%{$term}%", "%{$term}%"],
                );
            })
            ->when(($filters['sort'] ?? 'relevance') === 'experience', fn ($query) => $query->orderByDesc('years_experience'))
            ->when(($filters['sort'] ?? 'relevance') === 'price', fn ($query) => $query->orderByRaw('consultation_fee IS NULL')->orderBy('consultation_fee'))
            ->when(($filters['sort'] ?? 'relevance') === 'relevance', fn ($query) => $query->orderBy('is_demo')->orderByDesc('years_experience'))
            ->paginate(9)
            ->withQueryString();

        return view('directory.index', [
            'lawyers' => $lawyers,
            'categories' => self::categories(),
            'filters' => $filters,
        ]);
    }

    public function show(Lawyer $lawyer): View
    {
        abort_unless(Lawyer::query()->publiclyVisible()->whereKey($lawyer->getKey())->exists(), 404);
        $lawyer->load(['reviews.user'])->loadCount('reviews')->loadAvg('reviews', 'rating');
        $eligibleReview = auth()->user()?->role === 'client'
            ? auth()->user()->consultationRequests()
                ->where('lawyer_id', $lawyer->id)
                ->where('status', 'completed')
                ->whereDoesntHave('review')
                ->latest()
                ->first()
            : null;

        return view('directory.show', compact('lawyer', 'eligibleReview'));
    }

    public static function categories(): array
    {
        return Specialization::query()->orderBy('name')->get()->map(function (Specialization $specialization): array {
            $slug = Str::slug($specialization->name);
            $labelKey = 'app.specialties.'.$slug;
            $descriptionKey = 'app.specialty_descriptions.'.$slug;

            return [
                'name' => $specialization->name,
                'label' => Lang::has($labelKey) ? __($labelKey) : $specialization->name,
                'description' => Lang::has($descriptionKey)
                    ? __($descriptionKey)
                    : ($specialization->description ?: 'Legal support and representation in this area.'),
            ];
        })->all();
    }

    public static function categoryLabel(string $name): string
    {
        $key = 'app.specialties.'.Str::slug($name);

        return Lang::has($key) ? __($key) : $name;
    }
}
