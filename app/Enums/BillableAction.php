<?php

namespace App\Enums;

enum BillableAction: string
{
    case BookCreation = 'book_creation';
    case ChapterGeneration = 'chapter_generation';
    case ChapterEdit = 'chapter_edit';
    case ImageGeneration = 'image_generation';
    case ChatMessage = 'chat_message';
    case Transcription = 'transcription';

    /**
     * The minimum balance required before this action may start.
     */
    public function estimatedCredits(): int
    {
        return (int) config("billing.estimates.{$this->value}", 0);
    }

    /**
     * A human-readable label for this action.
     */
    public function label(): string
    {
        return match ($this) {
            self::BookCreation => 'create a new book',
            self::ChapterGeneration => 'write a new chapter',
            self::ChapterEdit => 'revise this chapter',
            self::ImageGeneration => 'create an illustration',
            self::ChatMessage => 'chat with this character',
            self::Transcription => 'transcribe your voice',
        };
    }
}
