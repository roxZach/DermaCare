<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    protected $fillable = ['user_id', 'specialty', 'qualifications', 'experience_years', 'consultation_fee', 'bio'];

    public function user() { return $this->belongsTo(User::class); }
    public function schedules() { return $this->hasMany(DoctorSchedule::class)->orderBy('day_of_week'); }
    public function appointments() { return $this->hasMany(Appointment::class); }
    public function reviews() { return $this->hasMany(DoctorReview::class); }

    public function getNameAttribute(): string
    {
        return $this->user?->name ?? 'Unknown';
    }

    /** Two-letter initials for avatar badges, e.g. "Dr. Ayesha Rahman" -> "AR". */
    public function getInitialsAttribute(): string
    {
        $parts = array_values(array_filter(preg_split('/\s+/', preg_replace('/^(dr\.?|prof\.?)\s+/i', '', $this->name))));
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last);
    }

    public function getAverageRatingAttribute(): ?float
    {
        $avg = $this->relationLoaded('reviews') ? $this->reviews->avg('rating') : $this->reviews()->avg('rating');
        return $avg ? round($avg, 1) : null;
    }

    /**
     * Free time slots for a given date, based on the weekly schedule minus booked appointments.
     */
    public function availableSlots(string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();
        return $this->slotsForRange($day, 1)[$day->toDateString()] ?? [];
    }

    /**
     * Free slots for $days consecutive days starting at $from, using a single appointments query.
     *
     * @return array<string, string[]> date (Y-m-d) => ["09:00", "09:20", ...]
     */
    public function slotsForRange(Carbon $from, int $days): array
    {
        $from = $from->copy()->startOfDay();
        $to = $from->copy()->addDays($days - 1);
        if ($to->lt(today())) {
            return [];
        }

        $taken = [];
        $this->appointments()->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->where('status', '!=', 'cancelled')->get(['date', 'time'])
            ->each(function ($a) use (&$taken) {
                $taken[$a->date->toDateString()][] = substr($a->time, 0, 5);
            });

        $out = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();
            $out[$key] = [];
            if ($day->lt(today())) {
                continue;
            }
            foreach ($this->schedules->where('day_of_week', $day->dayOfWeek) as $s) {
                $t = Carbon::parse($key . ' ' . $s->start_time);
                $end = Carbon::parse($key . ' ' . $s->end_time);
                $step = max(5, (int) $s->slot_minutes);
                while ($t->copy()->addMinutes($step)->lte($end)) {
                    $hm = $t->format('H:i');
                    if (! in_array($hm, $taken[$key] ?? [], true) && $t->isFuture()) {
                        $out[$key][] = $hm;
                    }
                    $t->addMinutes($step);
                }
            }
            sort($out[$key]);
            $out[$key] = array_values(array_unique($out[$key]));
        }
        return $out;
    }

    /**
     * Day-by-day availability for the booking calendar.
     *
     * @return array<int, array{date:string, day:string, num:string, month:string, count:int, works:bool}>
     */
    public function availabilityCalendar(int $days = 14): array
    {
        $workDays = $this->schedules->pluck('day_of_week')->unique()->all();
        $cal = [];
        foreach ($this->slotsForRange(today(), $days) as $date => $slots) {
            $d = Carbon::parse($date);
            $cal[] = [
                'date' => $date,
                'day' => $d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tmrw' : $d->format('D')),
                'num' => $d->format('j'),
                'month' => $d->format('M'),
                'count' => count($slots),
                'works' => in_array($d->dayOfWeek, $workDays, true),
            ];
        }
        return $cal;
    }

    /**
     * The earliest free slots within the next $days days.
     *
     * @return array<int, array{date:string, time:string, label:string}>
     */
    public function nextAvailableSlots(int $limit = 4, int $days = 14): array
    {
        $out = [];
        foreach ($this->slotsForRange(today(), $days) as $date => $slots) {
            foreach ($slots as $time) {
                $d = Carbon::parse("$date $time");
                $out[] = [
                    'date' => $date,
                    'time' => $time,
                    'label' => ($d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tomorrow' : $d->format('D, j M'))) . ' · ' . $d->format('g:i A'),
                ];
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }
        return $out;
    }
}
