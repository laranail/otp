<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Http\Requests;

use Stringable;
use Simtabi\Laranail\Otp\Rules\OtpFormat;
use Simtabi\Laranail\Otp\Support\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Auth\Authenticatable;
use Simtabi\Laranail\Otp\Http\Data\VerifyOtpData;

/**
 * The edge of a "enter your code" form. Extend it and say who the subject is and what the code is for.
 *
 * It checks shape only, with one message for every failure. Checking the code itself is the
 * action's job (`Otp::verify(...)->passes()`), so a code is never consumed by validation alone;
 * add `ValidOtp` to `rules()` when you want it checked and consumed there.
 */
abstract class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', app(OtpFormat::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => __('laranail/otp::validation.invalid'),
            'code.string'   => __('laranail/otp::validation.invalid'),
        ];
    }

    public function toData(): VerifyOtpData
    {
        return new VerifyOtpData(Subject::key($this->subject()), $this->purpose(), (string) $this->validated('code'));
    }

    abstract protected function subject(): Authenticatable|Stringable|string;

    abstract protected function purpose(): string;
}
