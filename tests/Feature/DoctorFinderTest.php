<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Smart Doctor Finder, booking calendar and AI Engine failover. */
class DoctorFinderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_finder_page_loads(): void
    {
        $this->get('/find-doctor?q=itchy+rash')->assertOk()->assertSee('Smart Doctor Finder');
    }

    public function test_changing_mole_is_urgent_and_matched_to_skin_cancer_specialist(): void
    {
        $r = $this->postJson('/find-doctor', ['problem' => 'A mole on my back changed colour and bleeds sometimes'])
            ->assertOk()->json();

        $this->assertSame('urgent', $r['urgency']['level']);
        $this->assertSame('mole', $r['conditions'][0]['key']);
        $this->assertStringContainsString('oncology', strtolower($r['doctors'][0]['specialty']));
        $this->assertNotEmpty($r['doctors'][0]['next_slots']);
    }

    public function test_eczema_goes_to_medical_dermatologist_and_pigmentation_to_cosmetic(): void
    {
        $eczema = $this->postJson('/find-doctor', ['problem' => 'itchy dry red patches on my elbows'])->json();
        $this->assertSame('routine', $eczema['urgency']['level']);
        $this->assertStringContainsString('Medical', $eczema['doctors'][0]['specialty']);

        $pigment = $this->postJson('/find-doctor', ['problem' => 'dark patches on my face after the sun'])->json();
        $this->assertStringContainsString('Cosmetic', $pigment['doctors'][0]['specialty']);
    }

    public function test_breathing_problems_trigger_emergency_advice(): void
    {
        $r = $this->postJson('/find-doctor', ['problem' => 'my lips are swollen and I have difficulty breathing'])->json();
        $this->assertSame('emergency', $r['urgency']['level']);
    }

    public function test_problem_is_required(): void
    {
        $this->postJson('/find-doctor', ['problem' => ''])->assertStatus(422);
    }

    public function test_calendar_returns_fourteen_days_and_matches_slots(): void
    {
        $doctor = Doctor::first();
        $cal = $this->getJson("/doctors/{$doctor->id}/calendar")->assertOk()->json();
        $this->assertCount(14, $cal['days']);

        $day = collect($cal['days'])->firstWhere('count', '>', 0);
        $slots = $this->getJson("/doctors/{$doctor->id}/slots?date={$day['date']}")->json('slots');
        $this->assertCount($day['count'], $slots);
    }

    public function test_booking_page_accepts_prefilled_slot_from_finder(): void
    {
        $patient = User::where('email', 'patient@dermacare.test')->first();
        $doctor = Doctor::first();
        $slot = $doctor->nextAvailableSlots(1)[0];

        $this->actingAs($patient)
            ->get("/patient/appointments/book?doctor={$doctor->id}&date={$slot['date']}&time={$slot['time']}&reason=Mole+check")
            ->assertOk()->assertSee('data-time="' . $slot['time'] . '"', false)->assertSee('Mole check');

        $this->actingAs($patient)->post('/patient/appointments', [
            'doctor_id' => $doctor->id, 'date' => $slot['date'], 'time' => $slot['time'], 'reason' => 'Mole check',
        ])->assertRedirect('/patient/appointments');
        $this->assertNotContains($slot['time'], $doctor->fresh()->availableSlots($slot['date']));
    }

    public function test_ai_service_fails_over_to_backup_engine_and_sends_api_key(): void
    {
        config(['services.ai.url' => 'http://primary.test', 'services.ai.fallback_urls' => 'http://backup.test',
            'services.ai.key' => 'secret-key']);
        Http::fake([
            'primary.test/*' => Http::response('Bad gateway', 502),
            'backup.test/*' => Http::response(['faq_id' => 1, 'score' => 0.9, 'engine' => 'tfidf']),
        ]);

        $r = app(\App\Services\AiService::class)->chatAsk('opening hours?');

        $this->assertTrue($r['ok']);
        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'http://backup.test') && $req->header('X-API-Key')[0] === 'secret-key');
    }
}
