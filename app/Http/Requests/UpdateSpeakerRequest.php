<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class UpdateSpeakerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        return [
            'type'       => ['required', Rule::in(['workshop', 'lecturer'])],
            'topic_name' => ['required', 'string', 'max:255'],
            'hours'      => ['required', 'numeric', 'min:0.5', 'max:999.99'],
            'full_name'  => ['required', 'string', 'max:255'],
            'specialty'  => ['required', 'string', 'max:255'],
            'call_id'    => [
                'required',
                Rule::in($user->calls->pluck('id')->toArray()),
            ],
        ];
    }
}