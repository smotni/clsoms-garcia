<?php

namespace App\Services;

use App\Models\LaundryOrder; // <-- Added this import
use App\Models\Customer;
use App\Models\ServiceType;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
//trylang
class LaundryOrderService
{
    public const EXPRESS_SERVICE_FEE = 150.00;
    private const MAX_ORDER_AMOUNT = 99999999.99;

    // <-- REMOVED: protected $orderRepository; and the __construct() method

    public function processNewOrder(array $validatedData)
    {
        return DB::transaction(function () use ($validatedData) {
            $phone = $this->formatPhone($validatedData['contact_number']);
            $address = preg_replace('/\s+/', ' ', trim($validatedData['address'])) ?? '';

            if (strlen($phone) < 10 || strlen($phone) > 11) {
                throw ValidationException::withMessages([
                    'contact_number' => 'Enter a valid contact number using 10–11 digits.',
                ]);
            }
            if ($address === '') {
                throw ValidationException::withMessages([
                    'address' => "Enter the customer's complete address.",
                ]);
            }

            $customer = Customer::firstOrNew(['phone' => $phone]);
            $customer->name = Str::title(preg_replace('/\s+/', ' ', trim($validatedData['customer_name'])) ?? '');
            $customer->address = $address;
            $customer->save();

            $expressService = (bool) ($validatedData['express_service'] ?? false);
            $expressFee = $expressService ? self::EXPRESS_SERVICE_FEE : 0;
            $subtotal = 0;
            $detailsData = [];

            foreach ($validatedData['items'] as $item) {
                $service = ServiceType::findOrFail($item['service_type_id']);
                $lineSubtotal = round((float) $service->price_per_kg * (float) $item['weight_kg'], 2);

                if (!is_finite($lineSubtotal) || $lineSubtotal > self::MAX_ORDER_AMOUNT || $subtotal > self::MAX_ORDER_AMOUNT - $lineSubtotal) {
                    throw ValidationException::withMessages([
                        'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                    ]);
                }

                $subtotal += $lineSubtotal;

                $detailsData[] = [
                    'service_type_id' => $service->id,
                    'weight' => $item['weight_kg'],
                    'subtotal' => $lineSubtotal,
                ];
            }

            $grandTotal = round($subtotal + $expressFee, 2);
            if ($grandTotal > self::MAX_ORDER_AMOUNT) {
                throw ValidationException::withMessages([
                    'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                ]);
            }

            // <-- CHANGED: Calls the local method instead of the repository
            $order = $this->createOrder([
                'customer_id' => $customer->id,
                'status' => 'pending',
                'payment_method' => $validatedData['payment_method'] ?? null,
                'payment_status' => $validatedData['payment_status'] ?? 'Unpaid',
                'pickup_date' => $validatedData['pickup_date'],
                'express_service' => $expressService,
                'express_fee' => $expressFee,
                'total_amount' => $grandTotal,
            ], $detailsData);

            $deliveryDate = $this->calculateDeliveryDate($validatedData['pickup_date'], $expressService);

            $order->delivery()->create([
                'delivery_date' => $deliveryDate,
                'delivery_status' => 'scheduled',
                'delivery_address' => $address,
            ]);

            return $order->load(['customer', 'orderDetails.serviceType', 'delivery']);
        });
    }

    public function findCustomerByPhone(string $contactNumber): ?Customer
    {
        $phone = $this->formatPhone($contactNumber);

        if (strlen($phone) < 10 || strlen($phone) > 11) {
            throw ValidationException::withMessages([
                'contact_number' => 'Enter a valid contact number using 10–11 digits.',
            ]);
        }

        return Customer::query()
            ->where('phone', $phone)
            ->first(['id', 'name', 'address']);
    }

    public function updateOrder(LaundryOrder $order, array $validatedData): void
    {
        DB::transaction(function () use ($order, $validatedData) {
            $phone = $this->formatPhone($validatedData['contact_number']);

            if (strlen($phone) < 10 || strlen($phone) > 11) {
                throw ValidationException::withMessages([
                    'contact_number' => 'Enter a valid contact number using 10–11 digits.',
                ]);
            }

            $subtotal = 0;
            $detailsData = [];

            foreach ($validatedData['items'] as $item) {
                $service = ServiceType::findOrFail($item['service_type_id']);
                $lineSubtotal = round((float) $service->price_per_kg * (float) $item['weight_kg'], 2);

                if (!is_finite($lineSubtotal) || $lineSubtotal > self::MAX_ORDER_AMOUNT || $subtotal > self::MAX_ORDER_AMOUNT - $lineSubtotal) {
                    throw ValidationException::withMessages([
                        'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                    ]);
                }

                $subtotal += $lineSubtotal;
                $detailsData[] = [
                    'service_type_id' => $service->id,
                    'weight' => $item['weight_kg'],
                    'subtotal' => $lineSubtotal,
                ];
            }

            $grandTotal = round($subtotal + (float) $order->express_fee, 2);
            if ($grandTotal > self::MAX_ORDER_AMOUNT) {
                throw ValidationException::withMessages([
                    'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                ]);
            }

            $order->customer()->update([
                'name' => Str::title(preg_replace('/\s+/', ' ', trim($validatedData['customer_name'])) ?? ''),
                'phone' => $phone,
            ]);

            $delivery = $order->delivery;
            $deliveryAddress = $validatedData['address'];
            $orderStatus = $validatedData['status'];
            $paymentStatus = $validatedData['payment_status'];
            $isCancelled = $orderStatus === 'cancelled' || $delivery?->delivery_status === 'cancelled';

            if ($isCancelled) {
                $orderStatus = 'cancelled';
                $paymentStatus = 'Refunded';
            } elseif ($delivery?->delivery_status === 'scheduled') {
                $orderStatus = 'pending';
            } elseif (in_array($delivery?->delivery_status, ['in_transit', 'rescheduled'], true)) {
                $orderStatus = 'processing';
            } elseif ($delivery?->delivery_status === 'delivered') {
                $orderStatus = 'completed';
                $paymentStatus = 'Paid';
            }

            $orderUpdates = [
                'status' => $orderStatus,
                'payment_status' => $paymentStatus,
                'pickup_date' => $validatedData['pickup_date'],
                'total_amount' => $grandTotal,
            ];
            if (\array_key_exists('payment_method', $validatedData)) {
                $orderUpdates['payment_method'] = $validatedData['payment_method'];
            }
            $order->update($orderUpdates);

            $order->orderDetails()->delete();
            foreach ($detailsData as $detail) {
                $order->orderDetails()->create($detail);
            }

            if ($delivery) {
                $deliveryUpdates = [];
                if ($delivery->delivery_status === 'scheduled') {
                    $deliveryUpdates['delivery_date'] = $this->calculateDeliveryDate(
                        $validatedData['pickup_date'],
                        (bool) $order->express_service,
                    );
                }
                if ($isCancelled) {
                    $deliveryUpdates['delivery_status'] = 'cancelled';
                    $deliveryUpdates['delivered_at'] = null;
                }
                $deliveryUpdates['delivery_address'] = $deliveryAddress;
                if ($deliveryUpdates !== []) {
                    $delivery->update($deliveryUpdates);
                }
            } else {
                $order->delivery()->create([
                    'delivery_date' => $this->calculateDeliveryDate(
                        $validatedData['pickup_date'],
                        (bool) $order->express_service,
                    ),
                    'delivery_status' => $isCancelled ? 'cancelled' : 'scheduled',
                    'delivery_address' => $deliveryAddress,
                ]);
            }
        });
    }

    private function calculateDeliveryDate(string $pickupDate, bool $expressService): string
    {
        return Carbon::parse($pickupDate)
            ->addDays($expressService ? 1 : 2)
            ->toDateString();
    }

    // ==========================================
    // NEW METHOD PASTED HERE
    // ==========================================
    public function createOrder(array $orderData, array $itemsData): LaundryOrder
    {
        // 1. Create the main order
        $order = LaundryOrder::create($orderData);

        // 2. Loop through the items and create the order details
        foreach ($itemsData as $item) {
            $order->orderDetails()->create($item);
        }

        return $order;
    }

    private function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}