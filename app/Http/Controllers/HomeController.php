<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Doctor;
use App\Models\Service;
use App\Services\DoctorRecommender;
use Illuminate\Http\Request;

/** Public pages that Guests can open without logging in. */
class HomeController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'services' => Service::where('is_active', true)->take(6)->get(),
            'doctors' => Doctor::with('user', 'reviews', 'schedules')->whereHas('user', fn ($q) => $q->where('is_active', true))->take(4)->get(),
            'articles' => Article::where('is_published', true)->latest()->take(3)->get(),
            'conditions' => DoctorRecommender::CONDITIONS,
            'stats' => [
                'doctors' => Doctor::whereHas('user', fn ($q) => $q->where('is_active', true))->count(),
                'patients' => \App\Models\Patient::count(),
                'services' => Service::where('is_active', true)->count(),
                'rating' => round((float) \App\Models\DoctorReview::avg('rating'), 1),
            ],
        ]);
    }

    public function services()
    {
        $services = Service::where('is_active', true)->orderBy('category')->orderBy('name')->get()->groupBy('category');
        return view('public.services', compact('services'));
    }

    // Use case: Search & View Dermatologists
    public function doctors(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $doctors = Doctor::with('user', 'reviews')
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->when($q, fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('specialty', 'like', "%$q%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$q%"));
            }))->with('schedules')->get();
        $specialties = Doctor::distinct()->pluck('specialty');
        return view('public.doctors', compact('doctors', 'q', 'specialties'));
    }

    // Use case: View profile + <<extend>> Check Doctor Availability
    public function doctor(Doctor $doctor)
    {
        $doctor->load('user', 'schedules', 'reviews.patient');
        return view('public.doctor', compact('doctor'));
    }

    /** JSON list of free slots, used by the booking forms and the availability checker. */
    public function slots(Request $request, Doctor $doctor)
    {
        $date = $request->validate(['date' => 'required|date'])['date'];
        return response()->json(['date' => $date, 'slots' => $doctor->availableSlots($date)]);
    }

    /** JSON: the next 14 days with the number of free slots per day (booking date picker). */
    public function calendar(Doctor $doctor)
    {
        $doctor->load('schedules');
        return response()->json([
            'days' => $doctor->availabilityCalendar(14),
            'next' => $doctor->nextAvailableSlots(1)[0] ?? null,
        ]);
    }

    /** Smart Doctor Finder page: describe a skin problem, get matched dermatologists and times. */
    public function findDoctor(Request $request)
    {
        return view('public.find-doctor', [
            'q' => trim((string) $request->query('q')),
            'conditions' => DoctorRecommender::CONDITIONS,
        ]);
    }

    /** JSON: recommended doctors for a problem description (used by the finder, booking page and chatbot). */
    public function recommend(Request $request, DoctorRecommender $recommender)
    {
        $data = $request->validate(['problem' => 'required|string|min:3|max:1000']);
        return response()->json($recommender->recommend($data['problem']));
    }

    public function articles()
    {
        return view('public.articles', ['articles' => Article::where('is_published', true)->latest()->paginate(9)]);
    }

    public function article(Article $article)
    {
        abort_unless($article->is_published, 404);
        return view('public.article', compact('article'));
    }
}
