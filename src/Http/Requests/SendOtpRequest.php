<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Http\Requests;

use Stringable;
use Simtabi\Laranail\Otp\Support\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Auth\Authenticatable;
use Simtabi\Laranail\Otp\Http\Data\SendOtpData;

/**
 * The edge of a "send me a code" form. Extend it and say who the subject is, what the code is for
 * and which channel carries it. The destination is read from the `destination` input; override
 * `destination()` to read it from the user instead.
 */
abstract class SendOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['destination' => ['required', 'string', 'max:255']];
    }

    public function toData(): SendOtpData
    {
        return new SendOtpData(Subject::key($this->subject()), $this->purpose(), $this->channel(), $this->destination());
    }

    abstract protected function subject(): Authenticatable|Stringable|string;

    abstract protected function purpose(): string;

    abstract protected function channel(): string;

    protected function destination(): string
    {
        return (string) $this->validated('destination');
    }
}
