<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * Smart Doctor Finder.
 *
 * Reads a patient's description of their skin problem ("itchy red patches on my elbows for 2 weeks"),
 * recognises the likely problem area(s), checks for red-flag symptoms, and ranks the clinic's
 * dermatologists by how well their specialty and profile fit, their rating, and how soon they are free.
 *
 * It runs entirely inside Laravel (no Python AI Engine needed), so it keeps working even when the
 * AI Engine is offline. It never diagnoses: it only suggests who to see and how soon.
 */
class DoctorRecommender
{
    /**
     * Problem areas. keywords: word prefixes / phrases in the patient's text (weight 1, phrases with a
     * space count double). tags: words to look for in a doctor's specialty, bio and qualifications.
     */
    public const CONDITIONS = [
        'mole' => [
            'short' => "skin-cancer screening",
            'label' => 'Moles, spots & skin-cancer check',
            'icon' => 'bi-search-heart',
            'keywords' => ['mole', 'melanoma', 'cancer', 'dark spot', 'black spot', 'brown spot', 'new spot', 'birthmark',
                'freckle', 'lesion', 'lump', 'growth', 'bump', 'keratosis', 'skin tag', 'irregular', 'asymmetr',
                'border', 'changed colour', 'changed color', 'changing', 'growing', 'bigger', 'won\'t heal', 'not healing',
                'doesn\'t heal', 'non healing', 'ulcer', 'crust', 'dermoscop', 'mole check', 'mole mapping', 'bcc', 'carcinoma'],
            'tags' => ['oncolog' => 3, 'cancer' => 3, 'mole' => 2, 'dermoscop' => 2, 'melanoma' => 2, 'surg' => 1, 'lesion' => 1],
            'service' => ['mole', 'skin check', 'biopsy'],
            'advice' => 'A dermatologist can examine the spot with a dermatoscope. Bring photos if it has changed over time.',
        ],
        'eczema' => [
            'short' => "eczema & rashes",
            'label' => 'Eczema, rashes & allergies',
            'icon' => 'bi-bandaid',
            'keywords' => ['eczema', 'dermatitis', 'rash', 'itch', 'dry skin', 'red patch', 'redness', 'flak', 'hive',
                'urticaria', 'allerg', 'contact dermatitis', 'irritat', 'sensitive skin', 'burning skin', 'welts', 'red skin'],
            'tags' => ['eczema' => 3, 'dermatitis' => 3, 'allerg' => 2, 'medical' => 2, 'rash' => 1, 'itch' => 1, 'general' => 1],
            'service' => ['consultation'],
            'advice' => 'Avoid scratching and harsh soaps. Note any new products, foods or medicines that might trigger it.',
        ],
        'psoriasis' => [
            'short' => "psoriasis",
            'label' => 'Psoriasis & scaly plaques',
            'icon' => 'bi-layers',
            'keywords' => ['psoriasis', 'plaque', 'scaly', 'scales ', 'silvery', 'thick skin', 'flaky patch', 'elbow', 'knees'],
            'tags' => ['psoriasis' => 3, 'medical' => 2, 'general' => 1],
            'service' => ['consultation'],
            'advice' => 'Psoriasis is very treatable. Note when flare-ups happen and any joint pain.',
        ],
        'acne' => [
            'short' => "acne",
            'label' => 'Acne & breakouts',
            'icon' => 'bi-droplet-half',
            'keywords' => ['acne', 'pimple', 'zit', 'blackhead', 'whitehead', 'breakout', 'cyst', 'oily', 'pores', 'rosacea'],
            'tags' => ['acne' => 3, 'medical' => 1, 'rosacea' => 2, 'general' => 1],
            'service' => ['consultation'],
            'advice' => 'Don\'t squeeze spots, it causes scarring. Bring a list of products you currently use.',
        ],
        'infection' => [
            'short' => "skin infections",
            'label' => 'Skin infections & warts',
            'icon' => 'bi-virus',
            'keywords' => ['infect', 'fungal', 'fungus', 'ringworm', 'boil ', 'boils ', 'abscess', 'pus ', 'impetigo', 'scabies',
                'wart', 'cold sore', 'herpes', 'shingles', 'athlete', 'yeast', 'cellulitis', 'blister', 'oozing', 'tinea'],
            'tags' => ['infection' => 3, 'medical' => 2, 'fungal' => 2, 'general' => 1],
            'service' => ['consultation'],
            'advice' => 'Keep the area clean and dry, and avoid sharing towels until it has been checked.',
        ],
        'hair_nails' => [
            'short' => "hair & nail problems",
            'label' => 'Hair, scalp & nails',
            'icon' => 'bi-scissors',
            'keywords' => ['hair', 'bald', 'alopecia', 'thinning', 'dandruff', 'scalp', 'nail', 'toenail', 'fingernail'],
            'tags' => ['hair' => 3, 'trich' => 3, 'nail' => 3, 'scalp' => 2, 'medical' => 1, 'general' => 1],
            'service' => ['consultation'],
            'advice' => 'Note when the change started and any recent illness, stress, diet change or new medicine.',
        ],
        'pigment' => [
            'short' => "pigmentation",
            'label' => 'Pigmentation & uneven tone',
            'icon' => 'bi-palette',
            'keywords' => ['pigment', 'melasma', 'dark patch', 'uneven', 'sun spot', 'age spot', 'tan ', 'tanned', 'tanning', 'dull',
                'dark circle', 'discolo', 'brighten', 'glow'],
            'tags' => ['pigment' => 3, 'melasma' => 3, 'cosmetic' => 2, 'laser' => 2, 'peel' => 1, 'aesthetic' => 2],
            'service' => ['peel', 'laser', 'cosmetic'],
            'advice' => 'Use a broad-spectrum SPF 30+ daily. Pigmentation responds best when sun exposure is controlled.',
        ],
        'cosmetic' => [
            'short' => "scars & cosmetic care",
            'label' => 'Scars, ageing & cosmetic care',
            'icon' => 'bi-stars',
            'keywords' => ['scar', 'wrinkle', 'fine line', 'ageing', 'aging', 'anti age', 'laser', 'chemical peel', 'botox', 'filler',
                'tattoo', 'stretch mark', 'cosmetic', 'acne scar', 'sagging', 'rejuven', 'hair removal'],
            'tags' => ['cosmetic' => 3, 'laser' => 3, 'scar' => 2, 'aesthetic' => 3, 'peel' => 2, 'pigment' => 1],
            'service' => ['laser', 'peel', 'cosmetic'],
            'advice' => 'Cosmetic treatments work best on healthy skin, so any active skin problem is treated first.',
        ],
        'vitiligo' => [
            'short' => "vitiligo",
            'label' => 'White patches & vitiligo',
            'icon' => 'bi-circle-half',
            'keywords' => ['vitiligo', 'white patch', 'white spot', 'loss of colour', 'loss of color', 'depigment', 'light patch'],
            'tags' => ['vitiligo' => 3, 'pigment' => 2, 'medical' => 2, 'general' => 1],
            'service' => ['consultation'],
            'advice' => 'Early treatment of vitiligo gives the best results. Photos help track change.',
        ],
        'child' => [
            'short' => "children's skin",
            'label' => 'Children\'s skin',
            'icon' => 'bi-balloon-heart',
            'keywords' => ['child', 'baby', 'babies', 'kid ', 'kids ', 'toddler', 'infant', 'son ', 'daughter', 'newborn', 'nappy', 'diaper'],
            'tags' => ['child' => 3, 'paediatric' => 3, 'pediatric' => 3, 'medical' => 1],
            'service' => ['consultation'],
            'advice' => 'Bring the child\'s vaccination card and a list of any creams already tried.',
        ],
    ];

    /** Symptoms that need immediate emergency care (not a clinic appointment). */
    private const EMERGENCY = ['can\'t breathe', 'cannot breathe', 'difficulty breathing', 'trouble breathing', 'short of breath',
        'swollen lip', 'swollen tongue', 'swollen throat', 'throat swelling', 'face swelling', 'anaphyla',
        'skin peeling off', 'large blister', 'widespread blister', 'severe burn', 'chemical burn', 'unconscious', 'fainted'];

    /** Red flags that mean "be seen within days", mostly melanoma warning signs. */
    private const URGENT = ['bleed', 'growing fast', 'growing quickly', 'rapidly', 'changed colour', 'changed color',
        'changing colour', 'changing color', 'changed shape', 'getting bigger', 'irregular', 'won\'t heal', 'not healing',
        'doesn\'t heal', 'non healing', 'ulcer', 'fever', 'spreading', 'severe pain', 'very painful', 'pus ', 'itchy mole', 'new mole'];

    public function recommend(string $problem, int $limit = 3): array
    {
        $text = $this->normalise($problem);

        // 1. Which problem areas does the description mention?
        $scores = [];
        foreach (self::CONDITIONS as $key => $c) {
            $s = 0;
            foreach ($c['keywords'] as $kw) {
                if ($this->has($text, $kw)) {
                    $s += str_contains($kw, ' ') ? 2 : 1;
                }
            }
            if ($s > 0) {
                $scores[$key] = $s;
            }
        }
        arsort($scores);
        $total = array_sum($scores) ?: 1;
        $conditions = collect($scores)->take(3)->map(fn ($s, $key) => [
            'key' => $key,
            'label' => self::CONDITIONS[$key]['label'],
            'icon' => self::CONDITIONS[$key]['icon'],
            'confidence' => (int) round(100 * $s / $total),
            'weight' => $s / $total,
            'advice' => self::CONDITIONS[$key]['advice'],
        ])->values();

        // 2. How urgent is it?
        $urgency = $this->urgency($text);

        // 3. Rank doctors
        $doctors = Doctor::with('user', 'schedules', 'reviews')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))->get();

        $ranked = $doctors->map(fn (Doctor $d) => $this->scoreDoctor($d, $conditions, $urgency['level']))
            ->sortByDesc('score')->values();

        // Scores are already on a 0..1 scale: show them as a friendly "match" percentage
        $ranked = $ranked->map(function ($r) {
            $r['match'] = max(20, min(99, (int) round(100 * $r['score'])));
            unset($r['score']);
            return $r;
        });

        return [
            'query' => $problem,
            'conditions' => $conditions->map(fn ($c) => collect($c)->except('weight')->all())->all(),
            'understood' => $conditions->isNotEmpty(),
            'urgency' => $urgency,
            'service' => $this->service($conditions),
            'doctors' => $ranked->take($limit)->all(),
        ];
    }

    private function scoreDoctor(Doctor $d, Collection $conditions, string $urgency): array
    {
        $profile = $this->normalise($d->specialty . ' ' . $d->specialty . ' ' . $d->bio . ' ' . $d->qualifications);
        $specialty = $this->normalise($d->specialty);

        // Specialty fit (0..1)
        $fit = 0.0;
        $why = [];
        foreach ($conditions as $c) {
            $tags = self::CONDITIONS[$c['key']]['tags'];
            $max = array_sum($tags);
            $got = 0;
            foreach ($tags as $tag => $w) {
                if ($this->has($profile, $tag)) {
                    $got += $w * ($this->has($specialty, $tag) ? 1.0 : 0.8);
                }
            }
            $part = $max ? min(1, $got / ($max * 0.55)) : 0;
            $fit += $c['weight'] * $part;
            if ($part >= 0.35) {
                $why[] = 'Experienced with ' . self::CONDITIONS[$c['key']]['short'];
            }
        }
        if ($conditions->isEmpty()) {
            // Nothing specific recognised: prefer general / medical dermatologists
            $fit = $this->has($profile, 'general') || $this->has($profile, 'medical') ? 0.6 : 0.35;
        }

        $rating = $d->average_rating;
        $next = $d->nextAvailableSlots(4, 14);
        $soonDays = $next ? (int) round(today()->diffInDays(\Carbon\Carbon::parse($next[0]['date']), true)) : 30;
        $soonness = max(0, 1 - $soonDays / 14);

        // Weights: urgent problems care more about seeing someone quickly
        [$wFit, $wRate, $wSoon, $wExp] = match ($urgency) {
            'urgent', 'emergency' => [0.55, 0.10, 0.30, 0.05],
            default => [0.65, 0.15, 0.12, 0.08],
        };
        $score = $wFit * $fit
            + $wRate * (($rating ?? 3.8) / 5)
            + $wSoon * $soonness
            + $wExp * min(1, $d->experience_years / 15);
        if (! $next) {
            $score *= 0.6; // fully booked for two weeks
        }

        $why = array_slice(array_unique($why), 0, 2);
        if ($rating) {
            $why[] = "Rated {$rating}★ by patients";
        }
        if ($d->experience_years >= 10) {
            $why[] = "{$d->experience_years} years of experience";
        }
        if ($next && $soonDays <= 1) {
            $why[] = 'Available ' . ($soonDays === 0 ? 'today' : 'tomorrow');
        }

        $bookParams = fn ($slot = null) => array_filter([
            'doctor' => $d->id, 'date' => $slot['date'] ?? null, 'time' => $slot['time'] ?? null,
        ]);
        $isPatient = auth()->user()?->hasRole('patient');

        return [
            'id' => $d->id,
            'name' => $d->name,
            'initials' => $d->initials,
            'specialty' => $d->specialty,
            'qualifications' => $d->qualifications,
            'experience' => $d->experience_years,
            'fee' => number_format((float) $d->consultation_fee, 0),
            'rating' => $rating,
            'reviews' => $d->reviews->count(),
            'reasons' => array_slice($why, 0, 3),
            'next_slots' => array_map(fn ($s) => $s + [
                'book_url' => route('patient.appointments.create', $bookParams($s)),
            ], $next),
            'profile_url' => route('doctors.show', $d),
            'book_url' => route('patient.appointments.create', $bookParams()),
            'can_book' => (bool) $isPatient,
            'score' => $score,
        ];
    }

    private function urgency(string $text): array
    {
        foreach (self::EMERGENCY as $w) {
            if ($this->has($text, $w)) {
                return ['level' => 'emergency', 'title' => 'Get emergency help now',
                    'message' => 'Symptoms like these can be serious. Call your local emergency number or go to the nearest emergency department. Do not wait for a clinic appointment.'];
            }
        }
        $flags = array_values(array_filter(self::URGENT, fn ($w) => $this->has($text, $w)));
        if ($flags) {
            return ['level' => 'urgent', 'title' => 'Please be seen soon',
                'message' => 'Some of what you describe (' . implode(', ', array_slice($flags, 0, 3)) . ') should be checked by a dermatologist within the next few days. We have prioritised the earliest available appointments.'];
        }
        return ['level' => 'routine', 'title' => 'Routine appointment',
            'message' => 'This sounds suitable for a regular appointment. Pick any time that suits you.'];
    }

    private function service(Collection $conditions): ?array
    {
        if ($conditions->isEmpty()) {
            return null;
        }
        $wanted = self::CONDITIONS[$conditions->first()['key']]['service'];
        $services = Service::where('is_active', true)->get();
        foreach ($wanted as $w) {
            $s = $services->first(fn ($s) => str_contains(mb_strtolower($s->name), $w));
            if ($s) {
                return ['name' => $s->name, 'price' => number_format((float) $s->price, 0), 'description' => $s->description];
            }
        }
        return null;
    }

    private function normalise(?string $s): string
    {
        $s = mb_strtolower((string) $s);
        $s = str_replace(['’', '‘', '`'], "'", $s);
        $s = preg_replace('/[^a-z0-9\' ]+/u', ' ', $s);
        return ' ' . preg_replace('/\s+/', ' ', trim($s)) . ' ';
    }

    /** True if $needle appears in $text starting at a word boundary (prefix match, so "itch" finds "itchy"). */
    private function has(string $text, string $needle): bool
    {
        return str_contains($text, ' ' . $needle);
    }
}
