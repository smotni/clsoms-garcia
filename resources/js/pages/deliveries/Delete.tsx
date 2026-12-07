import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Trash2 } from 'lucide-react';
import { useState } from 'react';

interface Delivery {
    id: number;
    laundry_order_id: number;
    delivery_date: string | null;
    delivery_status: string;
    order?: { customer?: { name?: string | null } | null } | null;
}

function formatDate(value: string | null) {
    if (!value) return '—';

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' }).format(date);
}

export default function Delete({ delivery }: { delivery: Delivery }) {
    const [processing, setProcessing] = useState(false);

    const deleteDelivery = () => {
        setProcessing(true);
        router.delete(`/deliveries/${delivery.id}`, {
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Deliveries', href: '/deliveries' },
                { title: `Delete order #${delivery.laundry_order_id}`, href: `/deliveries/${delivery.id}/delete` },
            ]}
        >
            <Head title={`Delete Delivery #${delivery.laundry_order_id}`} />
            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-4">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">DELIVERY MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Delete delivery</h1>
                        <p className="text-muted-foreground text-sm">
                            Confirm removal of the delivery record for order #{delivery.laundry_order_id}.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/deliveries">
                            <ArrowLeft aria-hidden="true" />
                            Back to deliveries
                        </Link>
                    </Button>
                </div>

                <Card className="max-w-xl">
                    <CardHeader>
                        <CardTitle>Delete this delivery?</CardTitle>
                        <CardDescription>The laundry order itself will remain in the system.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="rounded-lg border p-4">
                            <p className="font-medium">{delivery.order?.customer?.name ?? 'Unknown customer'}</p>
                            <p className="text-muted-foreground mt-2 text-sm">Order #{delivery.laundry_order_id}</p>
                            <p className="text-muted-foreground text-sm">Date: {formatDate(delivery.delivery_date)}</p>
                            <p className="text-muted-foreground text-sm">Status: {delivery.delivery_status.replaceAll('_', ' ')}</p>
                        </div>
                        <div className="flex justify-end gap-3">
                            <Button asChild variant="outline">
                                <Link href="/deliveries">Cancel</Link>
                            </Button>
                            <Button variant="destructive" onClick={deleteDelivery} disabled={processing}>
                                <Trash2 aria-hidden="true" />
                                {processing ? 'Deleting…' : 'Delete delivery'}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
