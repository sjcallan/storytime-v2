<?php

namespace Tests\Unit\Services;

use App\Models\Moderation;
use App\Services\Ai\OpenAi\ModerationService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ModerationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'logging.default' => 'null',
            'logging.deprecations.channel' => 'null',
            'ai.moderation.enabled' => true,
            'ai.moderation.min_threshold' => 0.5,
            'ai.providers.openai.api_key' => 'test-key',
        ]);
    }

    public function test_openai_flag_below_threshold_is_not_treated_as_a_violation(): void
    {
        $this->fakeModerationResponse(flagged: true, categories: ['violence' => true], scores: ['violence' => 0.42]);

        $result = $this->makeService()->moderate('The knight raised his sword against the dragon.');

        $this->assertTrue($result->passed());
        $this->assertSame([], $result->getFlaggedCategories());
    }

    public function test_score_at_or_above_threshold_is_a_violation(): void
    {
        $this->fakeModerationResponse(flagged: true, categories: ['violence' => true], scores: ['violence' => 0.81]);

        $result = $this->makeService()->moderate('Graphic violent text.');

        $this->assertTrue($result->failed());
        $this->assertSame(['violence'], $result->getFlaggedCategories());
        $this->assertSame('Content violates our safety policy regarding: violence.', $result->getViolationMessage());
    }

    public function test_score_above_threshold_is_a_violation_even_when_openai_does_not_flag(): void
    {
        $this->fakeModerationResponse(flagged: false, categories: ['violence' => false], scores: ['violence' => 0.55]);

        $result = $this->makeService()->moderate('Borderline text.');

        $this->assertTrue($result->failed());
        $this->assertSame(['violence'], $result->getFlaggedCategories());
    }

    public function test_content_passes_when_moderation_is_disabled(): void
    {
        config(['ai.moderation.enabled' => false]);
        Http::fake();

        $result = $this->makeService()->moderate('Anything at all.');

        $this->assertTrue($result->passed());
        Http::assertNothingSent();
    }

    public function test_content_passes_when_the_api_fails(): void
    {
        Http::fake(['*/moderations' => Http::response('error', 500)]);

        $result = $this->makeService()->moderate('Anything at all.');

        $this->assertTrue($result->passed());
    }

    /**
     * @param  array<string, bool>  $categories
     * @param  array<string, float>  $scores
     */
    protected function fakeModerationResponse(bool $flagged, array $categories, array $scores): void
    {
        Http::fake([
            '*/moderations' => Http::response([
                'id' => 'modr-test',
                'model' => 'omni-moderation-latest',
                'results' => [[
                    'flagged' => $flagged,
                    'categories' => $categories,
                    'category_scores' => $scores,
                ]],
            ]),
        ]);
    }

    protected function makeService(): ModerationService
    {
        return new class extends ModerationService
        {
            protected function recordModeration(
                string $input,
                array $response,
                bool $flagged,
                array $categories,
                array $categoryScores,
                ?string $moderationId,
                ?string $model,
                array $context,
            ): Moderation {
                return new Moderation;
            }
        };
    }
}
