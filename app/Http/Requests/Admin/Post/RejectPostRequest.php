<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Post;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class RejectPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();
        /** @var Post|null $post */
        $post = $this->route('post');

        return $user !== null && $post !== null && $user->can('reject', $post);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'review_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'review_notes.required' => 'Informe o motivo da devolução para orientar o correspondente.',
            'review_notes.min' => 'O motivo da devolução deve ter pelo menos :min caracteres.',
        ];
    }
}
