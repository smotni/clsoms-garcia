import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';

interface ServiceType {
    id: number;
    name: string;
    price_per_kg: string | number;
}

interface Order {
    id: number;
    order_id?: number;
    status: string;
    payment_method: string | null;
    payment_status: string;
    pickup_date: string | null;
    express_fee: string | number;
    customer?: {
        name?: string | null;
        phone?: string | null;
        address?: string | null;
    } | null;
    delivery?: { delivery_address?: string | null } | null;
    order_details: {
        id: number;
        service_type_id: number;
        weight: string | number;
        subtotal: string | number;
        service_type?: { name?: string | null } | null;
    }[];
}

interface EditProps {
    order: Order;
    serviceTypes: ServiceType[];
    minPickupDate: string;
    maxPickupDate: string;
}

export default function Update({ order, serviceTypes, minPickupDate, maxPickupDate }: EditProps) {
    const savedPickupDate = order.pickup_date?.slice(0, 10) ?? '';
    const pickupDateInCurrentYear = savedPickupDate >= minPickupDate && savedPickupDate <= maxPickupDate ? savedPickupDate : '';
    const { data, setData, patch, processing, errors } = useForm({
        customer_name: order.customer?.name ?? '',
        contact_number: order.customer?.phone ?? '',
        address: order.delivery?.delivery_address ?? order.customer?.address ?? '',
        pickup_date: pickupDateInCurrentYear,
        status: order.status,
        payment_method: order.payment_method ?? '',
        payment_status: order.payment_status ?? 'Unpaid',
        items: order.order_details.map((item) => ({
            service_type_id: item.service_type_id.toString(),
            weight_kg: item.weight.toString(),
        })),
    });

    const getNestedError = (key: string) => Object.entries(errors).find(([errorKey]) => errorKey === key)?.[1];
    const itemsTotal = data.items.reduce((total, item) => {
        const pricePerKg = Number(serviceTypes.find((service) => service.id.toString() === item.service_type_id)?.price_per_kg ?? 0);
        const weight = Number(item.weight_kg);
        return total + (Number.isFinite(weight) ? pricePerKg * weight : 0);
    }, 0);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        patch(`/orders/${order.id}`);
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Orders List', href: '/orders-list' },
                { title: `Update order #${order.order_id ?? order.id}`, href: `/orders/${order.id}/update` },
            ]}
        >
            <Head title={`Update Order #${order.order_id ?? order.id}`} />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">ORDER MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Update order #{order.order_id ?? order.id}</h1>
                        <p className="text-muted-foreground text-sm">Update the customer and order information.</p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/orders-list">
                            <ArrowLeft aria-hidden="true" />
                            Back to orders
                        </Link>
                    </Button>
                </div>

                <Card className="max-w-3xl">
                    <CardHeader>
                        <CardTitle>Order details</CardTitle>
                        <CardDescription>Update customer, delivery, payment, order, and laundry item details.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="space-y-2 sm:col-span-2">
                                    <Label htmlFor="customer_name">Customer name</Label>
                                    <Input
                                        id="customer_name"
                                        value={data.customer_name}
                                        onChange={(event) => setData('customer_name', event.target.value)}
                                        aria-invalid={Boolean(errors.customer_name)}
                                        required
                                    />
                                    {errors.customer_name && <p className="text-destructive text-sm">{errors.customer_name}</p>}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="contact_number">Contact number</Label>
                                    <Input
                                        id="contact_number"
                                        type="tel"
                                        value={data.contact_number}
                                        onChange={(event) => setData('contact_number', event.target.value)}
                                        aria-invalid={Boolean(errors.contact_number)}
                                        required
                                    />
                                    {errors.contact_number && <p className="text-destructive text-sm">{errors.contact_number}</p>}
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <Label htmlFor="address">Delivery address</Label>
                                    <Textarea
                                        id="address"
                                        autoComplete="street-address"
                                        maxLength={500}
                                        value={data.address}
                                        onChange={(event) => setData('address', event.target.value)}
                                        aria-invalid={Boolean(errors.address)}
                                        placeholder="House No., Street, Barangay, City/Municipality, Province"
                                        required
                                    />
                                    {errors.address && <p className="text-destructive text-sm">{errors.address}</p>}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="pickup_date">Pickup date</Label>
                                    <Input
                                        id="pickup_date"
                                        type="date"
                                        min={minPickupDate}
                                        max={maxPickupDate}
                                        value={data.pickup_date}
                                        onChange={(event) => {
                                            const value = event.target.value;
                                            if (value && (value < minPickupDate || value > maxPickupDate)) return;
                                            setData('pickup_date', value);
                                        }}
                                        aria-invalid={Boolean(errors.pickup_date)}
                                        required
                                    />
                                    <p className="text-muted-foreground text-xs">Pickup dates must be within {minPickupDate.slice(0, 4)}.</p>
                                    {errors.pickup_date && <p className="text-destructive text-sm">{errors.pickup_date}</p>}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="status">Order status</Label>
                                    <Select value={data.status} onValueChange={(value) => setData('status', value)}>
                                        <SelectTrigger id="status" aria-invalid={Boolean(errors.status)}>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="pending">Pending</SelectItem>
                                            <SelectItem value="processing">Processing</SelectItem>
                                            <SelectItem value="ready">Ready</SelectItem>
                                            <SelectItem value="completed">Completed</SelectItem>
                                            <SelectItem value="cancelled">Cancelled</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    {errors.status && <p className="text-destructive text-sm">{errors.status}</p>}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="payment_method">Payment method</Label>
                                    <Select value={data.payment_method} onValueChange={(value) => setData('payment_method', value)}>
                                        <SelectTrigger id="payment_method" aria-invalid={Boolean(errors.payment_method)}>
                                            <SelectValue placeholder="Select a payment method" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="Cash">Cash</SelectItem>
                                            <SelectItem value="GCash">GCash</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    {errors.payment_method && <p className="text-destructive text-sm">{errors.payment_method}</p>}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="payment_status">Payment status</Label>
                                    <Select value={data.payment_status} onValueChange={(value) => setData('payment_status', value)}>
                                        <SelectTrigger id="payment_status" aria-invalid={Boolean(errors.payment_status)}>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="Unpaid">Unpaid</SelectItem>
                                            <SelectItem value="Paid">Paid</SelectItem>
                                            <SelectItem value="Refunded">Refunded</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p className="text-muted-foreground text-xs">Cancelled orders are automatically marked Refunded.</p>
                                    {errors.payment_status && <p className="text-destructive text-sm">{errors.payment_status}</p>}
                                </div>
                            </div>

                            <section className="space-y-4 border-t pt-6">
                                <div>
                                    <h2 className="text-sm font-semibold">Service items</h2>
                                    <p className="text-muted-foreground mt-1 text-sm">
                                        The order total is recalculated from the selected services and weights.
                                    </p>
                                </div>
                                {data.items.map((item, index) => {
                                    const serviceTypeId = `service_type_${index}`;
                                    const weightId = `weight_kg_${index}`;

                                    return (
                                        <div key={index} className="grid gap-4 rounded-lg border p-4 sm:grid-cols-[1fr_1fr_auto]">
                                            <div className="space-y-2">
                                                <Label htmlFor={serviceTypeId}>Service type</Label>
                                                <Select
                                                    value={item.service_type_id}
                                                    onValueChange={(value) =>
                                                        setData(
                                                            'items',
                                                            data.items.map((currentItem, currentIndex) =>
                                                                currentIndex === index ? { ...currentItem, service_type_id: value } : currentItem,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <SelectTrigger
                                                        id={serviceTypeId}
                                                        aria-invalid={Boolean(getNestedError(`items.${index}.service_type_id`))}
                                                    >
                                                        <SelectValue placeholder="Select a service" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {serviceTypes.map((serviceType) => (
                                                            <SelectItem key={serviceType.id} value={serviceType.id.toString()}>
                                                                {serviceType.name}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                                {getNestedError(`items.${index}.service_type_id`) && (
                                                    <p className="text-destructive text-sm">{getNestedError(`items.${index}.service_type_id`)}</p>
                                                )}
                                            </div>
                                            <div className="space-y-2">
                                                <Label htmlFor={weightId}>Weight (kg)</Label>
                                                <Input
                                                    id={weightId}
                                                    type="number"
                                                    min="0.1"
                                                    max="100"
                                                    step="0.1"
                                                    value={item.weight_kg}
                                                    aria-invalid={Boolean(getNestedError(`items.${index}.weight_kg`))}
                                                    onChange={(event) =>
                                                        setData(
                                                            'items',
                                                            data.items.map((currentItem, currentIndex) =>
                                                                currentIndex === index
                                                                    ? { ...currentItem, weight_kg: event.target.value }
                                                                    : currentItem,
                                                            ),
                                                        )
                                                    }
                                                    required
                                                />
                                                {getNestedError(`items.${index}.weight_kg`) && (
                                                    <p className="text-destructive text-sm">{getNestedError(`items.${index}.weight_kg`)}</p>
                                                )}
                                            </div>
                                            <div className="flex items-end sm:justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Remove service item ${index + 1}`}
                                                    disabled={data.items.length === 1}
                                                    onClick={() =>
                                                        setData(
                                                            'items',
                                                            data.items.filter((_, itemIndex) => itemIndex !== index),
                                                        )
                                                    }
                                                >
                                                    <Trash2 aria-hidden="true" />
                                                    Remove
                                                </Button>
                                            </div>
                                        </div>
                                    );
                                })}
                                {errors.items && <p className="text-destructive text-sm">{errors.items}</p>}
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={serviceTypes.length === 0}
                                    onClick={() =>
                                        setData('items', [...data.items, { service_type_id: serviceTypes[0]?.id.toString() ?? '', weight_kg: '' }])
                                    }
                                >
                                    <Plus aria-hidden="true" />
                                    Add service
                                </Button>
                                <p className="text-right text-sm font-semibold tabular-nums">
                                    Updated total: ₱{(itemsTotal + Number(order.express_fee)).toFixed(2)}
                                </p>
                            </section>

                            <div className="flex justify-end gap-3 border-t pt-5">
                                <Button asChild variant="outline">
                                    <Link href="/orders-list">Cancel</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Saving…' : 'Save changes'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
