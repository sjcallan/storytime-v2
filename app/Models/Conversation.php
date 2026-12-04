<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversation extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    public const THREAD_PARTICIPANT_READER = 'reader';

    protected $fillable = [
        'user_id',
        'profile_id',
        'character_id',
        'type',
        'character_name',
        'character_age',
        'character_gender',
        'character_nationality',
        'character_description',
        'character_backstory',
        'thread_participant_key',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    /**
     * When thread_participant_key is not the reader sentinel, the book character the user is speaking as.
     */
    public function speakingAsCharacter(): BelongsTo
    {
        return $this->belongsTo(Character::class, 'thread_participant_key', 'id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }
}
