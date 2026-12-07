<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryRequest;
use App\Http\Requests\UpdateDeliveryRequest;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use App\Services\DomainService;
use Illuminate\Http\JsonResponse; // Added for strict return typing
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    public function __construct(private DomainService $service) {}

    public function indexPage(Request $request): Response
    {
        return $this->renderIndexPage($request, 'deliveries/Index');
    }

    private function renderIndexPage(Request $request, string $component): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:scheduled,in_transit,delivered,rescheduled,cancelled'],
        ]);

        $query = Delivery::whereHas('order')
            ->with(['order.customer', 'order.orderDetails.serviceType']);

        if (isset($filters['search']) && $filters['search'] !== '') {
            $search = trim($filters['search']);
            $orderIdSearch = ltrim($search, '#');
            $query->whereHas('order', function ($orderQuery) use ($search, $orderIdSearch) {
                $orderQuery->whereHas('customer', fn ($customerQuery) => $customerQuery
                    ->where('name', 'like', "%{$search}%"));

                if (ctype_digit($orderIdSearch)) {
                    $orderQuery->orWhere('id', (int) $orderIdSearch);
                }
            });
        }

        if (!empty($filters['status'])) {
            $query->where('delivery_status', $filters['status']);
        }

        $deliveries = $query
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summaryQuery = Delivery::whereHas('order');
        $summary = [
            'totalDeliveries' => (clone $summaryQuery)->count(),
            'scheduled' => (clone $summaryQuery)->where('delivery_status', 'scheduled')->count(),
            'inTransit' => (clone $summaryQuery)->where('delivery_status', 'in_transit')->count(),
            'delivered' => (clone $summaryQuery)->where('delivery_status', 'delivered')->count(),
        ];

        return Inertia::render($component, [
            'deliveries' => $deliveries,
            'summary' => $summary,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function updatePage(UpdateDeliveryRequest $request, Delivery $delivery): RedirectResponse
    {
        $this->service->updateDelivery((int) $delivery->getKey(), $request->validated());

        return redirect()->route('deliveries.index')->with('success', 'Delivery updated successfully!');
    }

    public function createPage(): Response
    {
        return Inertia::render('deliveries/Create', [
            'orders' => LaundryOrder::doesntHave('delivery')
                ->whereNotNull('pickup_date')
                ->with('customer')
                ->orderByDesc('pickup_date')
                ->get(['id', 'customer_id', 'pickup_date']),
            'today' => now()->toDateString(),
        ]);
    }

    public function updateForm(Delivery $delivery): Response
    {
        return Inertia::render('deliveries/Update', [
            'delivery' => $delivery->load(['order.customer']),
            'today' => now()->toDateString(),
        ]);
    }

    public function confirmDelete(Delivery $delivery): Response
    {
        return Inertia::render('deliveries/Delete', [
            'delivery' => $delivery->load(['order.customer']),
        ]);
    }

    public function storePage(StoreDeliveryRequest $request): RedirectResponse
    {
        $this->service->createDelivery($request->validated());

        return redirect()->route('deliveries.index')->with('success', 'Delivery scheduled successfully!');
    }

    public function destroyPage(Delivery $delivery): RedirectResponse
    {
        $this->service->deleteDelivery((int) $delivery->getKey());

        return redirect()->route('deliveries.index')->with('success', 'Delivery deleted successfully!');
    }

    public function index(): JsonResponse
    {
       $deliveries = Delivery::whereHas('order')
                              ->with(['order.customer', 'order.orderDetails.serviceType'])
                              ->orderBy('delivery_date')
                              ->orderBy('id')
                              ->paginate(10);
        return response()->json($deliveries);
    }

    public function create(): JsonResponse
    {
        
        $orders = LaundryOrder::doesntHave('delivery')
            ->latest('pickup_date') // Optimization: Show newest pickups first
            ->get(['id', 'order_id', 'pickup_date']); // Optimization: Added 'id' for React keys
            
        return response()->json(['orders' => $orders]);
    }

    /**
     * OPTIMIZED: store()
     */
    public function store(StoreDeliveryRequest $request): JsonResponse
    {
        // 1. The Service handles the business logic.
        // 2. $request->validated() guarantees safe data.
        $delivery = $this->service->createDelivery($request->validated());
        
        // 3. Return a structured JSON response with the 201 Created status.
        return response()->json([
            'message' => 'Delivery successfully created.',
            'data'    => $delivery
        ], 201);
    }

    /**
     * OPTIMIZED: update()
     */
    public function update(UpdateDeliveryRequest $request, int $id): JsonResponse
    {
        // 1. Strict Typing: Changing `$id` to `int $id` ensures PHP rejects strings.
        // 2. Removed the (int) cast inside the function because the parameter is now strictly typed.
        $delivery = $this->service->updateDelivery($id, $request->validated());
        
        // 3. Return a structured JSON response
        return response()->json([
            'message' => 'Delivery successfully updated.',
            'data'    => $delivery
        ]);
    }
}