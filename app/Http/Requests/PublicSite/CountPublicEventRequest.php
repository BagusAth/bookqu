<?php

declare(strict_types=1);

namespace App\Http\Requests\PublicSite;

use App\Domain\PublicSite\PublicEvent;
use App\Domain\PublicSite\VisitSource;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class CountPublicEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['event' => ['required', 'string', Rule::enum(PublicEvent::class)]];
    }

    public function event(): PublicEvent
    {
        return PublicEvent::from($this->validated('event'));
    }

    public function source(): VisitSource
    {
        return VisitSource::fromInput($this->input('source'));
    }

    /** A beacon has no page to return to, so a refusal is a plain 422 and not a redirect with session errors. */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->noContent(422));
    }
}
