import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Archive, ClipboardList, RotateCcw } from 'lucide-react';
import { useState } from 'react';

interface ArchivedOrder {
    id: number;
    order_id?: number;
    status?: string | null;
    payment_status?: string | null;
    customer?: { name?: string | null; phone?: string | null; address?: string | null } | null;
    delivery?: { delivery_status?: string | null } | null;
    grand_total?: string | number | null;
    total_amount?: string | number | null;
    created_at?: string | null;
    deleted_at?: string | null;
}

interface ArchivedProps {
    orders: {
        data: ArchivedOrder[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
}

const statusStyles: Record<string, string> = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    processing: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-300',
    ready: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    completed: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    scheduled: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    rescheduled: 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-300',
    in_transit: 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-300',
    delivered: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    paid: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300',
    unpaid: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300',
    refunded: 'border-muted bg-muted text-muted-foreground',
    cancelled: 'border-destructive/20 bg-destructive/10 text-destructive',
};

function formatCurrency(amount: string | number | null | undefined) {
    const value = Number(amount ?? 0);

    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2,
    }).format(Number.isFinite(value) ? value : 0);
}

function formatDate(value: string | null | undefined) {
    if (!value) return '—';

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' }).format(date);
}

function formatStatus(status: string) {
    return status
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

export default function Archived({ orders }: ArchivedProps) {
    const [restoringOrderId, setRestoringOrderId] = useState<number | null>(null);

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Orders List', href: '/orders-list' },
                { title: 'Archived orders', href: '/orders-archived' },
            ]}
        >
            <Head title="Archived orders" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">ORDER MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Archived orders</h1>
                        <p className="text-muted-foreground text-sm">Orders you archive are kept here and removed from the active order list.</p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/orders-list">
                            <ClipboardList aria-hidden="true" />
                            Back to orders
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader className="border-b px-5 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <div className="bg-primary/10 text-primary rounded-lg p-2">
                                <Archive aria-hidden="true" className="size-5" />
                            </div>
                            <div>
                                <CardTitle className="text-base">Archived orders</CardTitle>
                                <CardDescription>
                                    {orders.total} {orders.total === 1 ? 'order' : 'orders'} archived
                                </CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        {orders.data.length === 0 ? (
                            <div className="flex flex-col items-center px-6 py-16 text-center">
                                <div className="bg-muted text-muted-foreground mb-4 rounded-full p-4">
                                    <Archive aria-hidden="true" className="size-7" />
                                </div>
                                <h2 className="text-base font-semibold">No archived orders</h2>
                                <p className="text-muted-foreground mt-1 text-sm">Orders you archive will appear here.</p>
                            </div>
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="pl-6">Order ID</TableHead>
                                                <TableHead>Customer details</TableHead>
                                                <TableHead>Laundry status</TableHead>
                                                <TableHead>Delivery status</TableHead>
                                                <TableHead>Payment status</TableHead>
                                                <TableHead>Grand total</TableHead>
                                                <TableHead>Date created</TableHead>
                                                <TableHead className="pr-6 text-right">Archived on</TableHead>
                                                <TableHead className="pr-6 text-right">Actions</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {orders.data.map((order) => {
                                                const status = order.status?.trim() || 'Pending';
                                                const paymentStatus = order.payment_status?.trim() || 'Unpaid';

                                                return (
                                                    <TableRow key={order.order_id ?? order.id}>
                                                        <TableCell className="pl-6 font-medium">#{order.order_id ?? order.id}</TableCell>
                                                        <TableCell>
                                                            <p className="font-medium">{order.customer?.name || 'Unknown customer'}</p>
                                                            <p className="text-muted-foreground text-xs">
                                                                {order.customer?.phone || 'Contact not recorded'}
                                                            </p>
                                                            <p
                                                                className="text-muted-foreground max-w-56 truncate text-xs"
                                                                title={order.customer?.address || undefined}
                                                            >
                                                                {order.customer?.address || 'Address not recorded'}
                                                            </p>
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge
                                                                variant="outline"
                                                                className={
                                                                    statusStyles[status.toLowerCase()] ?? 'border-muted bg-muted text-muted-foreground'
                                                                }
                                                            >
                                                                {status}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell>
                                                            {order.delivery?.delivery_status ? (
                                                                <Badge
                                                                    variant="outline"
                                                                    className={
                                                                        statusStyles[order.delivery.delivery_status.toLowerCase()] ??
                                                                        'border-muted bg-muted text-muted-foreground'
                                                                    }
                                                                >
                                                                    {formatStatus(order.delivery.delivery_status)}
                                                                </Badge>
                                                            ) : (
                                                                <span className="text-muted-foreground">Not scheduled</span>
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge
                                                                variant="outline"
                                                                className={
                                                                    statusStyles[paymentStatus.toLowerCase()] ??
                                                                    'border-muted bg-muted text-muted-foreground'
                                                                }
                                                            >
                                                                {paymentStatus}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell className="tabular-nums">
                                                            {formatCurrency(order.grand_total ?? order.total_amount)}
                                                        </TableCell>
                                                        <TableCell className="text-muted-foreground">{formatDate(order.created_at)}</TableCell>
                                                        <TableCell className="text-muted-foreground pr-6 text-right">
                                                            {formatDate(order.deleted_at)}
                                                        </TableCell>
                                                        <TableCell className="pr-6 text-right">
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                disabled={restoringOrderId !== null}
                                                                aria-label={`Restore order #${order.order_id ?? order.id}`}
                                                                onClick={() => {
                                                                    setRestoringOrderId(order.id);
                                                                    router.post(`/orders/${order.id}/restore`, {}, {
                                                                        onFinish: () => setRestoringOrderId(null),
                                                                    });
                                                                }}
                                                            >
                                                                <RotateCcw aria-hidden="true" />
                                                                {restoringOrderId === order.id ? 'Restoring…' : 'Restore'}
                                                            </Button>
                                                        </TableCell>
                                                    </TableRow>
                                                );
                                            })}
                                        </TableBody>
                                    </Table>
                                </div>
                                {orders.last_page > 1 && (
                                    <div className="flex items-center justify-between border-t px-5 py-4 sm:px-6">
                                        <Button asChild variant="outline" size="sm" disabled={!orders.prev_page_url}>
                                            {orders.prev_page_url ? (
                                                <Link href={orders.prev_page_url} preserveScroll>
                                                    Previous
                                                </Link>
                                            ) : (
                                                <span>Previous</span>
                                            )}
                                        </Button>
                                        <span className="text-muted-foreground text-sm">
                                            Page {orders.current_page} of {orders.last_page}
                                        </span>
                                        <Button asChild variant="outline" size="sm" disabled={!orders.next_page_url}>
                                            {orders.next_page_url ? (
                                                <Link href={orders.next_page_url} preserveScroll>
                                                    Next
                                                </Link>
                                            ) : (
                                                <span>Next</span>
                                            )}
                                        </Button>
                                    </div>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
