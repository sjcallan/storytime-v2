<?php

namespace App\Services\Billing;

use App\Enums\ImageStatus;
use App\Models\Chapter;
use App\Models\ConversationMessage;
use App\Models\CreditTransaction;
use App\Models\Image;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class UsageMeter
{
    public function __construct(protected CreditLedgerService $ledger) {}

    /**
     * Charge for a successfully generated image. Each distinct output is charged once.
     */
    public function chargeImage(Image $image): ?CreditTransaction
    {
        if ($image->status !== ImageStatus::Complete || blank($image->image_url)) {
            return null;
        }

        $user = $this->resolveUser($image->user_id ?? $image->book?->user_id);

        if ($user === null) {
            return null;
        }

        return $this->charge(
            $user,
            $this->cost('image'),
            'Illustration · '.$image->type->label(),
            'image:'.$image->id.':'.sha1($image->image_url),
            $image,
            $image->profile_id,
        );
    }

    /**
     * Charge for chapter text once its body is generated. Rewrites and edits produce a new body and are charged again.
     */
    public function chargeChapter(Chapter $chapter): ?CreditTransaction
    {
        if ($chapter->status !== 'complete' || blank($chapter->body)) {
            return null;
        }

        $user = $this->resolveUser($chapter->user_id);

        if ($user === null) {
            return null;
        }

        return $this->charge(
            $user,
            $this->cost('chapter_text'),
            'Chapter '.$chapter->sort.($chapter->title ? ' · '.Str::limit($chapter->title, 60) : ''),
            'chapter:'.$chapter->id.':'.sha1($chapter->body),
            $chapter,
            $chapter->profile_id,
        );
    }

    /**
     * Charge for a successful character chat reply.
     */
    public function chargeChatReply(ConversationMessage $message): ?CreditTransaction
    {
        $conversation = $message->conversation;
        $user = $this->resolveUser($conversation?->user_id);

        if ($user === null) {
            return null;
        }

        return $this->charge(
            $user,
            $this->cost('chat_message'),
            'Character chat · '.($conversation->character_name ?? 'Character'),
            'chat:'.$message->id,
            $message,
            $conversation->profile_id,
        );
    }

    /**
     * Charge for a successful voice transcription.
     */
    public function chargeTranscription(User $user, ?string $profileId = null): ?CreditTransaction
    {
        return $this->charge(
            $user,
            $this->cost('transcription'),
            'Voice transcription',
            'transcription:'.Str::ulid(),
            null,
            $profileId,
        );
    }

    /**
     * Charge for a generated image that is not stored as an Image record (profile avatars, theme backgrounds).
     */
    public function chargeStandaloneImage(User $user, string $label, ?string $profileId = null): ?CreditTransaction
    {
        return $this->charge(
            $user,
            $this->cost('image'),
            'Illustration · '.$label,
            'image:standalone:'.Str::ulid(),
            null,
            $profileId,
        );
    }

    /**
     * Spend credits unless the user is exempt from billing.
     */
    protected function charge(
        User $user,
        int $credits,
        string $description,
        string $reference,
        ?Model $subject,
        ?string $profileId,
    ): ?CreditTransaction {
        if ($user->isBillingExempt()) {
            return null;
        }

        try {
            return $this->ledger->spend($user, $credits, $description, $reference, $subject, $profileId);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    protected function cost(string $key): int
    {
        return (int) config("billing.costs.{$key}", 0);
    }

    protected function resolveUser(?string $userId): ?User
    {
        return $userId ? User::query()->find($userId) : null;
    }
}
