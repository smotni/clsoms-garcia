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

interface AvailableOrder {
    id: number;
    pickup_date: string | null;
    customer?: { name?: string | null; address?: string | null } | null;
}

export default function Create({ orders, today }: { orders: AvailableOrder[]; today: string }) {
    const { data, setData, post, processing, errors } = useForm({
        laundry_order_id: '',
        delivery_date: '',
        delivery_address: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/deliveries');
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Deliveries', href: '/deliveries' },
                { title: 'Create delivery', href: '/deliveries/create' },
            ]}
        >
            <Head title="Create Delivery" />
            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">DELIVERY MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Create delivery</h1>
                        <p className="text-muted-foreground text-sm">Schedule delivery for an existing laundry order.</p>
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
                        <CardDescription>Select an order without a delivery. Leave the date blank to use its standard schedule.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="space-y-2">
                                <Label htmlFor="laundry_order_id">Laundry order</Label>
                                <Select
                                    value={data.laundry_order_id}
                                    onValueChange={(value) => {
                                        setData('laundry_order_id', value);
                                        const order = orders.find((item) => item.id.toString() === value);
                                        setData('delivery_address', order?.customer?.address ?? '');
                                    }}
                                >
                                    <SelectTrigger id="laundry_order_id" aria-invalid={Boolean(errors.laundry_order_id)}>
                                        <SelectValue placeholder="Choose an order" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {orders.map((order) => (
                                            <SelectItem key={order.id} value={order.id.toString()}>
                                                Order #{order.id} · {order.customer?.name ?? 'Unknown customer'}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.laundry_order_id && <p className="text-destructive text-sm">{errors.laundry_order_id}</p>}
                                {orders.length === 0 && <p className="text-muted-foreground text-sm">There are no orders available to schedule.</p>}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="delivery_date">Delivery date</Label>
                                <Input
                                    id="delivery_date"
                                    type="date"
                                    min={today}
                                    value={data.delivery_date}
                                    onChange={(event) => setData('delivery_date', event.target.value)}
                                    aria-invalid={Boolean(errors.delivery_date)}
                                />
                                {errors.delivery_date && <p className="text-destructive text-sm">{errors.delivery_date}</p>}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="delivery_address">Delivery address</Label>
                                <Textarea
                                    id="delivery_address"
                                    maxLength={500}
                                    value={data.delivery_address}
                                    onChange={(event) => setData('delivery_address', event.target.value)}
                                    aria-invalid={Boolean(errors.delivery_address)}
                                    placeholder="Use the customer's address or enter another location"
                                />
                                {errors.delivery_address && <p className="text-destructive text-sm">{errors.delivery_address}</p>}
                            </div>
                            <div className="flex justify-end gap-3 border-t pt-5">
                                <Button asChild variant="outline">
                                    <Link href="/deliveries">Cancel</Link>
                                </Button>
                                <Button type="submit" disabled={processing || orders.length === 0 || !data.laundry_order_id}>
                                    {processing ? 'Creating…' : 'Create delivery'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
