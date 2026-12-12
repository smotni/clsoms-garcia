<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EditLaundryOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $address = preg_replace('/\s+/', ' ', trim((string) $this->input('address', ''))) ?? '';
        $this->merge(['address' => $address]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s\.\-]+$/'],
            'contact_number' => ['required', 'string', 'regex:/^[+0-9() .-]{10,20}$/'],
            'address' => ['required', 'string', 'max:500'],
            'pickup_date' => [
                'required',
                'date',
                'after_or_equal:'.now()->startOfYear()->toDateString(),
                'before_or_equal:'.now()->endOfYear()->toDateString(),
            ],
            'status' => ['required', 'in:pending,processing,ready,completed,cancelled'],
            'payment_method' => ['sometimes', 'nullable', 'in:Cash,GCash'],
            'payment_status' => ['required', 'in:Unpaid,Paid,Refunded'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_type_id' => ['required', 'exists:service_types,id'],
            'items.*.weight_kg' => [
                'required',
                'numeric',
                'min:0.1',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!is_numeric($value)) {
                        return;
                    }

                    $weight = (float) $value;
                    if (is_finite($weight) && $weight <= 100) {
                        return;
                    }

                    if (str_contains((string) $value, 'e') || str_contains((string) $value, 'E')) {
                        $fail('That weight is too large to be a valid laundry order.');
                        return;
                    }

                    $fail('This order amount is too high to be valid. Please enter a realistic laundry weight.');
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.regex' => 'The customer name may only contain letters, spaces, and hyphens.',
            'contact_number.regex' => 'Enter a valid contact number using 10–11 digits.',
            'address.required' => "Enter the customer's complete address.",
            'address.max' => 'The address may not be greater than 500 characters.',
            'pickup_date.after_or_equal' => 'Pickup date must be within the current calendar year.',
            'pickup_date.before_or_equal' => 'Pickup date must be within the current calendar year.',
        ];
    }
}
