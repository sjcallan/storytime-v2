<?php

namespace App\Http\Requests;

use App\Models\Character;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GetCharacterChatConversationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'as_character_id' => ['nullable', 'string', 'ulid'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $character = $this->route('character');
            if (! $character instanceof Character) {
                return;
            }

            $value = $this->input('as_character_id');
            if (! $value) {
                return;
            }

            if (! $character->book_id) {
                $validator->errors()->add(
                    'as_character_id',
                    'Speaking as another character is only available for characters that belong to a story.'
                );

                return;
            }

            if ($value === $character->id) {
                $validator->errors()->add(
                    'as_character_id',
                    'You cannot speak as the same character you are chatting with.'
                );

                return;
            }

            $peer = Character::query()
                ->where('id', $value)
                ->where('book_id', $character->book_id)
                ->where('user_id', auth()->id())
                ->first();

            if (! $peer) {
                $validator->errors()->add(
                    'as_character_id',
                    'That character is not part of this book.'
                );
            }
        });
    }
}
