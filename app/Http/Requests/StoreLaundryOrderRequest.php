<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class StoreLaundryOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // MUST BE TRUE
    }

    protected function prepareForValidation(): void
    {
        $address = preg_replace('/\s+/', ' ', trim((string) $this->input('address', ''))) ?? '';
        $this->merge(['address' => $address]);
    }

    public function rules(): array
    {
        return [
            // Blocks numbers, symbols, and spam text in names.
            // Only allows letters, spaces, periods, and hyphens.
            'customer_name'     => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s\.\-]+$/'],
            
            'contact_number'    => ['required', 'string', 'regex:/^[+0-9() .-]{10,20}$/'],
            'address'           => ['required', 'string', 'max:500'],
            'pickup_date'       => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->endOfYear()->toDateString()],
            'payment_method'    => ['nullable', 'in:Cash,GCash'],
            'payment_status'    => ['nullable', 'in:Unpaid,Paid'],
            'express_service'   => ['nullable', 'boolean'],

            'items'                     => ['required', 'array', 'min:1'],
            'items.*.service_type_id'   => [
                'required',
                Rule::exists('service_types', 'id')
                    ->where(fn (Builder $query) => $query->whereIn('name', ['Dry Clean', 'Wash'])),
            ],
            
            // Max weight is now strictly 100kg per item
            'items.*.weight_kg'         => [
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
            'customer_name.regex'        => 'The customer name may only contain letters, spaces, and hyphens.',
            'contact_number.regex'       => 'Enter a valid contact number using 10–11 digits.',
            'address.required'           => "Enter the customer's complete address.",
            'address.max'                => 'The address may not be greater than 500 characters.',
            'pickup_date.after_or_equal' => 'Pickup date cannot be in the past.',
            'pickup_date.before_or_equal' => 'Pickup date must be within the current calendar year.',
            'items.required'             => 'At least one service item is required.',
            'items.*.weight_kg.min'      => 'Weight must be greater than 0.',
            
            // Updated error message to reflect the 100kg limit
            'items.*.weight_kg.max'      => 'Weight cannot exceed 100 kg per item.',
        ];
    }
}