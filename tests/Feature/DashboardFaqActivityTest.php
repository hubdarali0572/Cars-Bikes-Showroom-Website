<?php

namespace Tests\Feature;

use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFaqActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_offers_faq_creation_and_shows_two_recent_faqs(): void
    {
        $user = $this->createSuperAdmin();

        foreach (['First FAQ', 'Second FAQ', 'Third FAQ'] as $index => $question) {
            $date = now()->addMinutes($index);
            $faq = Faq::create([
                'question' => $question,
                'slug' => str($question)->slug()->toString(),
                'answer' => 'Answer for '.$question,
                'status' => 'published',
                'status_checking' => 'active',
                'published_at' => $date,
            ]);
            $faq->forceFill(['created_at' => $date, 'updated_at' => $date])->saveQuietly();
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('quickActions.faqs', true)
                ->has('recent.faqs', 2)
                ->where('recent.faqs.0.title', 'Third FAQ')
                ->where('recent.faqs.1.title', 'Second FAQ')
            );
    }
}
