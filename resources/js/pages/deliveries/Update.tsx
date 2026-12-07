import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent } from 'react';

type DeliveryStatus = 'scheduled' | 'in_transit' | 'delivered' | 'rescheduled' | 'cancelled';

interface Delivery {
    id: number;
    laundry_order_id: number;
    delivery_date: string | null;
    delivery_status: DeliveryStatus;
    delivery_address: string | null;
    order?: { customer?: { address?: string | null } | null } | null;
}

const statuses: DeliveryStatus[] = ['scheduled', 'in_transit', 'delivered', 'rescheduled', 'cancelled'];

function formatStatus(status: DeliveryStatus) {
    return status
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

export default function Update({ delivery, today }: { delivery: Delivery; today: string }) {
    const { data, setData, patch, processing, errors } = useForm({
        delivery_date: delivery.delivery_date?.slice(0, 10) ?? '',
        delivery_status: delivery.delivery_status,
        delivery_address: delivery.delivery_address ?? delivery.order?.customer?.address ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        patch(`/deliveries/${delivery.id}`);
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Deliveries', href: '/deliveries' },
                { title: `Update order #${delivery.laundry_order_id}`, href: `/deliveries/${delivery.id}/edit` },
            ]}
        >
            <Head title={`Update Delivery #${delivery.laundry_order_id}`} />
            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">DELIVERY MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Update delivery</h1>
                        <p className="text-muted-foreground text-sm">Change the date, status, or address for order #{delivery.laundry_order_id}.</p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/deliveries">
                            <ArrowLeft aria-hidden="true" />
                            Back to deliveries
                        </Link>
                    </Button>
                </div>

                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle>Delivery details</CardTitle>
                        <CardDescription>Changes to delivery status are synchronized with the laundry order.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="space-y-2">
                                <Label htmlFor="delivery_date">Delivery date</Label>
                                <Input
                                    id="delivery_date"
                                    type="date"
                                    min={today}
                                    value={data.delivery_date}
                                    onChange={(event) => setData('delivery_date', event.target.value)}
                                    aria-invalid={Boolean(errors.delivery_date)}
                                    required
                                />
                                {errors.delivery_date && <p className="text-destructive text-sm">{errors.delivery_date}</p>}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="delivery_status">Delivery status</Label>
                                <Select
                                    value={data.delivery_status}
                                    onValueChange={(value) => {
                                        if (statuses.some((status) => status === value)) setData('delivery_status', value as DeliveryStatus);
                                    }}
                                >
                                    <SelectTrigger id="delivery_status" aria-invalid={Boolean(errors.delivery_status)}>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {statuses.map((status) => (
                                            <SelectItem key={status} value={status}>
                                                {formatStatus(status)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.delivery_status && <p className="text-destructive text-sm">{errors.delivery_status}</p>}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="delivery_address">Delivery address</Label>
                                <Textarea
                                    id="delivery_address"
                                    maxLength={500}
                                    value={data.delivery_address}
                                    onChange={(event) => setData('delivery_address', event.target.value)}
                                    aria-invalid={Boolean(errors.delivery_address)}
                                    required
                                />
                                {errors.delivery_address && <p className="text-destructive text-sm">{errors.delivery_address}</p>}
                            </div>
                            <div className="flex justify-end gap-3 border-t pt-5">
                                <Button asChild variant="outline">
                                    <Link href="/deliveries">Cancel</Link>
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
