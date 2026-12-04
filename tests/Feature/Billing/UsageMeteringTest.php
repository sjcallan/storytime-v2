<?php

namespace Tests\Feature\Billing;

use App\Enums\ImageStatus;
use App\Enums\ImageType;
use App\Events\Chapter\ChapterCreatedEvent;
use App\Events\Chapter\ChapterUpdatedEvent;
use App\Models\Book;
use App\Models\Chapter;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Billing\Concerns\InteractsWithBilling;
use Tests\TestCase;

class UsageMeteringTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithBilling;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBilling([ChapterCreatedEvent::class, ChapterUpdatedEvent::class]);
    }

    public function test_completed_images_are_charged_once_per_output(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 50)->create();
        $image = $this->pendingImage($user);

        $image->update(['status' => ImageStatus::Complete, 'image_url' => 'images/first.png']);
        $image->update(['prompt' => 'A small edit that does not change the output']);

        $this->assertSame(50 - config('billing.costs.image'), $user->fresh()->totalCredits());

        $image->update(['status' => ImageStatus::Processing]);
        $image->update(['status' => ImageStatus::Complete, 'image_url' => 'images/regenerated.png']);

        $this->assertSame(50 - 2 * config('billing.costs.image'), $user->fresh()->totalCredits());
        $this->assertSame(2, $user->creditTransactions()->count());
    }

    public function test_failed_images_are_not_charged(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 50)->create();
        $image = $this->pendingImage($user);

        $image->update(['status' => ImageStatus::Error, 'error' => 'Provider timeout']);

        $this->assertSame(50, $user->fresh()->totalCredits());
    }

    public function test_uploaded_images_created_as_complete_are_not_charged(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 50)->create();

        Image::query()->create([
            'user_id' => $user->id,
            'type' => ImageType::BookCover,
            'status' => ImageStatus::Complete,
            'image_url' => 'uploads/cover.png',
        ]);

        $this->assertSame(50, $user->fresh()->totalCredits());
        $this->assertSame(0, $user->creditTransactions()->count());
    }

    public function test_completed_chapters_are_charged_and_rewrites_are_charged_again(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 50)->create();
        $chapter = $this->pendingChapter($user);
        $cost = config('billing.costs.chapter_text');

        $chapter->update(['status' => 'complete', 'body' => 'Once upon a time...']);
        $chapter->update(['title' => 'A new title']);

        $this->assertSame(50 - $cost, $user->fresh()->totalCredits());

        $chapter->update(['body' => 'A completely rewritten chapter.']);

        $this->assertSame(50 - 2 * $cost, $user->fresh()->totalCredits());
    }

    public function test_admins_are_not_charged(): void
    {
        $admin = User::factory()->admin()->withCredits(purchasedCredits: 50)->create();
        $image = $this->pendingImage($admin);

        $image->update(['status' => ImageStatus::Complete, 'image_url' => 'images/admin.png']);

        $this->assertSame(50, $admin->fresh()->totalCredits());
    }

    protected function pendingImage(User $user): Image
    {
        return Image::query()->create([
            'user_id' => $user->id,
            'type' => ImageType::ChapterHeader,
            'status' => ImageStatus::Pending,
        ]);
    }

    protected function pendingChapter(User $user): Chapter
    {
        $book = Book::withoutEvents(fn () => Book::query()->forceCreate([
            'user_id' => $user->id,
            'title' => 'The Billing Adventure',
            'type' => 'chapter_book',
        ]));

        return Chapter::query()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'sort' => 1,
            'status' => 'pending',
        ]);
    }
}
