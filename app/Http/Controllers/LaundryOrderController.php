<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaundryOrderRequest;
use App\Http\Requests\EditLaundryOrderRequest;
use App\Models\LaundryOrder;
use App\Models\ServiceType;
use App\Services\DashboardSummaryService;
use App\Services\LaundryOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LaundryOrderController extends Controller
{
    public function __construct(
        private LaundryOrderService $orderService,
        private DashboardSummaryService $dashboardSummary,
    ) {}

    public function create()
    {
        return Inertia::render('laundry/Create', [
            'serviceTypes' => ServiceType::query()
                ->whereIn('name', ['Dry Clean', 'Wash'])
                ->orderBy('name')
                ->get(['id', 'name', 'price_per_kg']),
            'expressFee' => LaundryOrderService::EXPRESS_SERVICE_FEE,
            'today' => now()->toDateString(),
            'maxPickupDate' => now()->endOfYear()->toDateString(),
        ]);
    }

    public function index()
    {
        $orders = LaundryOrder::with(['customer', 'delivery', 'orderDetails.serviceType'])
            ->latest()
            ->paginate(15);

        return Inertia::render('laundry/Index', [
            'orders' => $orders,
            'summary' => $this->dashboardSummary->get(),
        ]);
    }

    public function archived()
    {
        $orders = LaundryOrder::onlyTrashed()
            ->with(['customer', 'delivery', 'orderDetails.serviceType'])
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate(15);

        return Inertia::render('laundry/Archived', [
            'orders' => $orders,
        ]);
    }

    public function restoreArchived(int $order): RedirectResponse
    {
        $laundryOrder = LaundryOrder::withTrashed()->findOrFail($order);

        if ($laundryOrder->trashed()) {
            $laundryOrder->restore();
        }

        return redirect()->route('orders.index')->with('success', 'Laundry order restored successfully!');
    }

    public function store(StoreLaundryOrderRequest $request)
    {
        $this->orderService->processNewOrder($request->validated());

        return redirect()->back()->with('success', 'Laundry order created successfully!');
    }

    public function lookupCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contact_number' => ['required', 'string', 'regex:/^[+0-9() .-]{10,20}$/'],
        ]);
        $customer = $this->orderService->findCustomerByPhone($validated['contact_number']);

        return response()->json([
            'customer' => $customer?->only(['name', 'address']),
        ]);
    }

    public function updateForm(LaundryOrder $order)
    {
        return Inertia::render('laundry/Update', [
            'order' => $order->load(['customer', 'delivery', 'orderDetails.serviceType']),
            'serviceTypes' => ServiceType::query()
                ->orderBy('name')
                ->get(['id', 'name', 'price_per_kg']),
            'minPickupDate' => now()->startOfYear()->toDateString(),
            'maxPickupDate' => now()->endOfYear()->toDateString(),
        ]);
    }

    public function confirmDelete(LaundryOrder $order)
    {
        return Inertia::render('laundry/Delete', [
            'order' => $order->load(['customer', 'delivery']),
        ]);
    }

    public function updatePage(EditLaundryOrderRequest $request, LaundryOrder $order): RedirectResponse
    {
        $this->orderService->updateOrder($order, $request->validated());

        return redirect()->route('orders.index')->with('success', 'Laundry order updated successfully!');
    }

    public function destroy(LaundryOrder $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index')->with('success', 'Laundry order archived successfully!');
    }
}