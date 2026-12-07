import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Archive, ArrowLeft } from 'lucide-react';
import { useState } from 'react';

interface Order {
    id: number;
    order_id?: number;
    status?: string | null;
    total_amount?: string | number | null;
    customer?: { name?: string | null; phone?: string | null } | null;
}

export default function Delete({ order }: { order: Order }) {
    const [processing, setProcessing] = useState(false);
    const number = order.order_id ?? order.id;

    const archiveOrder = () => {
        setProcessing(true);
        router.delete(`/orders/${order.id}`, {
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Orders List', href: '/orders-list' },
                { title: `Delete order #${number}`, href: `/orders/${order.id}/delete` },
            ]}
        >
            <Head title={`Delete Order #${number}`} />
            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">ORDER MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Delete order #{number}</h1>
                        <p className="text-muted-foreground text-sm">Confirm removal of this laundry order from active records.</p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/orders-list">
                            <ArrowLeft aria-hidden="true" />
                            Back to orders
                        </Link>
                    </Button>
                </div>

                <Card className="max-w-xl">
                    <CardHeader>
                        <CardTitle>Archive this order?</CardTitle>
                        <CardDescription>
                            This order will be hidden from active order and delivery lists. Its record is retained and can be restored by an
                            administrator.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="rounded-lg border p-4">
                            <p className="font-medium">{order.customer?.name ?? 'Unknown customer'}</p>
                            <p className="text-muted-foreground text-sm">{order.customer?.phone ?? 'No contact number'}</p>
                            <p className="text-muted-foreground mt-2 text-sm">Status: {order.status ?? 'Unknown'}</p>
                        </div>
                        <div className="flex justify-end gap-3">
                            <Button asChild variant="outline">
                                <Link href="/orders-list">Cancel</Link>
                            </Button>
                            <Button variant="destructive" onClick={archiveOrder} disabled={processing}>
                                <Archive aria-hidden="true" />
                                {processing ? 'Deleting…' : 'Delete order'}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
