<?php

namespace Tests\Unit\Services;

use App\Services\Ai\AiManager;
use App\Services\Ai\Contracts\AiChatServiceInterface;
use App\Services\Ai\OpenAi\ModerationResult;
use App\Services\Ai\OpenAi\ModerationService;
use App\Services\Book\BookService;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class BookServiceInspirationTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    protected array $systemPrompts = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['logging.default' => 'null', 'logging.deprecations.channel' => 'null']);
    }

    public function test_returns_suggestion_that_passes_moderation(): void
    {
        $this->fakeChat(['A lighthouse keeper discovers the lamp is calling to ships from another century.']);
        $this->fakeModeration([false]);

        $inspiration = $this->generate(['age_level' => '8']);

        $this->assertSame('A lighthouse keeper discovers the lamp is calling to ships from another century.', $inspiration);
        $this->assertCount(1, $this->systemPrompts);
    }

    public function test_regenerates_when_suggestion_fails_moderation(): void
    {
        $this->fakeChat(['A trail of blood leads into the woods.', 'A trail of glowing pebbles leads into the woods.']);
        $this->fakeModeration([true, false]);

        $inspiration = $this->generate(['age_level' => '8']);

        $this->assertSame('A trail of glowing pebbles leads into the woods.', $inspiration);
        $this->assertCount(2, $this->systemPrompts);
        $this->assertStringContainsString('rejected by our content safety filter', $this->systemPrompts[1]);
    }

    public function test_returns_null_when_every_attempt_fails_moderation(): void
    {
        $this->fakeChat(['Violent idea one.', 'Violent idea two.', 'Violent idea three.']);
        $this->fakeModeration([true, true, true]);

        $this->assertNull($this->generate(['age_level' => '8']));
        $this->assertCount(3, $this->systemPrompts);
    }

    public function test_strips_surrounding_quotes_from_suggestion(): void
    {
        $this->fakeChat(['"A dragon who is afraid of the dark."']);
        $this->fakeModeration([false]);

        $this->assertSame('A dragon who is afraid of the dark.', $this->generate());
    }

    public function test_returns_null_on_ai_error_without_moderating(): void
    {
        $this->fakeChat([], error: 'Service unavailable');
        $this->mock(ModerationService::class, fn (MockInterface $mock) => $mock->shouldNotReceive('moderate'));

        $this->assertNull($this->generate());
    }

    public function test_young_readers_get_the_strictest_content_guidelines(): void
    {
        $this->fakeChat(['A gentle idea.']);
        $this->fakeModeration([false]);

        $this->generate(['age_level' => '8']);

        $this->assertStringContainsString('Never mention violence, fighting, weapons, blood', $this->systemPrompts[0]);
    }

    public function test_adult_readers_get_relaxed_content_guidelines(): void
    {
        $this->fakeChat(['A darker idea.']);
        $this->fakeModeration([false]);

        $this->generate(['age_level' => '18']);

        $this->assertStringContainsString('Avoid graphic gore', $this->systemPrompts[0]);
        $this->assertStringNotContainsString('Never mention violence', $this->systemPrompts[0]);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    protected function generate(array $overrides = []): ?string
    {
        return app(BookService::class)->generatePlotInspiration(array_merge([
            'type' => 'story',
            'genre' => 'adventure',
            'age_level' => '12',
            'inspiration_type' => 'plot',
        ], $overrides));
    }

    /**
     * @param  array<int, string>  $completions
     */
    protected function fakeChat(array $completions, ?string $error = null): void
    {
        $chat = Mockery::mock(AiChatServiceInterface::class);
        $chat->shouldReceive('resetMessages', 'setMaxTokens', 'addUserMessage');
        $chat->shouldReceive('setTemperature')->andReturn(0.9);
        $chat->shouldReceive('setContext')->andReturnUsing(function (?string $prompt): void {
            $this->systemPrompts[] = $prompt;
        });

        $responses = $error !== null
            ? [['error' => $error]]
            : array_map(fn (string $completion) => ['completion' => $completion], $completions);

        $chat->shouldReceive('chat')->andReturnValues($responses);

        $this->mock(AiManager::class, fn (MockInterface $mock) => $mock->shouldReceive('chat')->andReturn($chat));
    }

    /**
     * @param  array<int, bool>  $flaggedPerAttempt
     */
    protected function fakeModeration(array $flaggedPerAttempt): void
    {
        $results = array_map(fn (bool $flagged) => new ModerationResult(
            flagged: $flagged,
            categories: ['violence' => $flagged],
            categoryScores: ['violence' => $flagged ? 0.9 : 0.01],
            moderationId: null,
            model: null,
        ), $flaggedPerAttempt);

        $this->mock(ModerationService::class, fn (MockInterface $mock) => $mock
            ->shouldReceive('moderate')
            ->times(count($results))
            ->andReturnValues($results));
    }
}
