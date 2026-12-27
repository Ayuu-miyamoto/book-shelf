<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    /**
     * 認証は auth ミドルウェアで行う
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * 同じユーザーが同じ書籍に投稿できるレビューは1件まで。
     * 提供済みの Blade がエラーを表示するのは rating と comment のみのため、rating に表示する
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $alreadyReviewed = $this->route('book')
                ->reviews()
                ->where('user_id', $this->user()->id)
                ->exists();

            if ($alreadyReviewed) {
                $validator->errors()->add('rating', 'この書籍にはすでにレビューを投稿しています。');
            }
        });
    }
}
