import { LaundrySummaryCards, type LaundrySummary } from '@/components/laundry-summary-cards';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { Archive, ClipboardList, Eye, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';

interface Order {
    id: number;
    order_id?: number;
    customer?: { name?: string | null; phone?: string | null; address?: string | null } | null;
    status?: string | null;
    payment_method?: string | null;
    payment_status?: string | null;
    pickup_date?: string | null;
    express_service?: boolean;
    express_fee?: string | number | null;
    delivery?: { delivery_status?: string | null; delivery_date?: string | null; delivery_address?: string | null } | null;
    order_details?: {
        id: number;
        weight: string | number;
        subtotal: string | number;
        service_type?: { name?: string | null } | null;
    }[];
    grand_total?: string | number | null;
    total_amount?: string | number | null;
    created_at?: string | null;
}

interface IndexProps {
    summary: LaundrySummary;
    orders: {
        data: Order[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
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

export default function Index({ orders, summary }: IndexProps) {
    const [viewingOrder, setViewingOrder] = useState<Order | null>(null);

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Orders List', href: '/orders-list' },
            ]}
        >
            <Head title="Laundry Orders" />

            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <p className="text-primary text-sm font-medium">ORDER MANAGEMENT</p>
                        <h1 className="text-3xl font-semibold tracking-tight">Laundry orders</h1>
                        <p className="text-muted-foreground text-sm">Review and manage orders placed by your customers.</p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button asChild variant="outline">
                            <Link href="/orders-archived">
                                <Archive aria-hidden="true" />
                                Archived
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href="/create-order">
                                <Plus aria-hidden="true" />
                                Create order
                            </Link>
                        </Button>
                    </div>
                </div>

                <LaundrySummaryCards summary={summary} />

                <Card>
                    <CardHeader className="border-b px-5 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <div className="bg-primary/10 text-primary rounded-lg p-2">
                                <ClipboardList aria-hidden="true" className="size-5" />
                            </div>
                            <div>
                                <CardTitle className="text-base">All orders</CardTitle>
                                <CardDescription>
                                    {orders.total} {orders.total === 1 ? 'order' : 'orders'} in your system
                                </CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        {orders.data.length === 0 ? (
                            <div className="flex flex-col items-center px-6 py-16 text-center">
                                <div className="bg-muted text-muted-foreground mb-4 rounded-full p-4">
                                    <ClipboardList aria-hidden="true" className="size-7" />
                                </div>
                                <h2 className="text-base font-semibold">No orders yet</h2>
                                <p className="text-muted-foreground mt-1 max-w-sm text-sm">
                                    New laundry orders will appear here. Create your first order to get started.
                                </p>
                                <Button asChild className="mt-5">
                                    <Link href="/create-order">
                                        <Plus aria-hidden="true" />
                                        Create your first order
                                    </Link>
                                </Button>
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
                                                <TableHead className="pr-6 text-right">Date created</TableHead>
                                                <TableHead className="pr-6 text-right">Actions</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {orders.data.map((order) => {
                                                const status = order.status?.trim() || 'Pending';
                                                const statusClass =
                                                    statusStyles[status.toLowerCase()] ?? 'border-muted bg-muted text-muted-foreground';
                                                const paymentStatus = order.payment_status?.trim() || 'Unpaid';

                                                return (
                                                    <TableRow key={order.order_id ?? order.id}>
                                                        <TableCell className="pl-6 font-medium">#{order.order_id ?? order.id}</TableCell>
                                                        <TableCell>
                                                            <p className="font-medium">{order.customer?.name || 'Unknown customer'}</p>
                                                            <p className="text-muted-foreground text-xs">
                                                                {order.customer?.phone || 'Contact not recorded'}
                                                            </p>
                                                            <p className="text-muted-foreground max-w-56 truncate text-xs" title={order.customer?.address || undefined}>
                                                                {order.customer?.address || 'Address not recorded'}
                                                            </p>
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge variant="outline" className={statusClass}>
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
                                                        <TableCell className="text-muted-foreground pr-6 text-right">
                                                            {formatDate(order.created_at)}
                                                        </TableCell>
                                                        <TableCell className="pr-6 text-right">
                                                            <div className="flex justify-end gap-1">
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={`View order #${order.order_id ?? order.id}`}
                                                                    title="View order"
                                                                    onClick={() => setViewingOrder(order)}
                                                                >
                                                                    <Eye aria-hidden="true" />
                                                                </Button>
                                                                <Button asChild variant="ghost" size="icon">
                                                                    <Link
                                                                        href={`/orders/${order.id}/update`}
                                                                        aria-label={`Update order #${order.order_id ?? order.id}`}
                                                                        title="Update order"
                                                                    >
                                                                        <Pencil aria-hidden="true" />
                                                                    </Link>
                                                                </Button>
                                                                <Button
                                                                    asChild
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    className="text-destructive hover:text-destructive"
                                                                >
                                                                    <Link
                                                                        href={`/orders/${order.id}/delete`}
                                                                        aria-label={`Delete order #${order.order_id ?? order.id}`}
                                                                        title="Delete order"
                                                                    >
                                                                        <Archive aria-hidden="true" />
                                                                    </Link>
                                                                </Button>
                                                            </div>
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
            <Dialog open={viewingOrder !== null} onOpenChange={(open) => !open && setViewingOrder(null)}>
                {viewingOrder && (
                    <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-xl">
                        <DialogHeader>
                            <DialogTitle>Order #{viewingOrder.order_id ?? viewingOrder.id}</DialogTitle>
                            <DialogDescription>Customer and service information for this laundry order.</DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p className="text-muted-foreground text-sm">Customer</p>
                                <p className="font-medium">{viewingOrder.customer?.name || 'Unknown customer'}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Contact number</p>
                                <p className="font-medium">{viewingOrder.customer?.phone || '—'}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Order status</p>
                                <p className="font-medium">{formatStatus(viewingOrder.status?.trim() || 'pending')}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Payment method</p>
                                <p className="font-medium">{viewingOrder.payment_method ?? 'Not recorded'}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Payment status</p>
                                <p className="font-medium">{viewingOrder.payment_status ?? 'Unpaid'}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Delivery status</p>
                                <p className="font-medium">
                                    {viewingOrder.delivery?.delivery_status ? formatStatus(viewingOrder.delivery.delivery_status) : 'Not scheduled'}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Pickup date</p>
                                <p className="font-medium">{formatDate(viewingOrder.pickup_date)}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Delivery date</p>
                                <p className="font-medium">{formatDate(viewingOrder.delivery?.delivery_date)}</p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-muted-foreground text-sm">Delivery address</p>
                                <p className="font-medium">
                                    {viewingOrder.delivery?.delivery_address || viewingOrder.customer?.address || 'Address not recorded'}
                                </p>
                            </div>
                        </div>
                        {viewingOrder.order_details && viewingOrder.order_details.length > 0 && (
                            <div className="space-y-2 border-t pt-4">
                                <h2 className="text-sm font-semibold">Service items</h2>
                                {viewingOrder.order_details.map((item) => (
                                    <div key={item.id} className="flex justify-between gap-4 text-sm">
                                        <span>
                                            {item.service_type?.name ?? 'Laundry service'} · {item.weight} kg
                                        </span>
                                        <span className="tabular-nums">{formatCurrency(item.subtotal)}</span>
                                    </div>
                                ))}
                                {viewingOrder.express_service && (
                                    <div className="flex justify-between gap-4 text-sm">
                                        <span>Express service fee</span>
                                        <span className="tabular-nums">{formatCurrency(viewingOrder.express_fee)}</span>
                                    </div>
                                )}
                                <div className="flex justify-between border-t pt-2 font-semibold">
                                    <span>Total</span>
                                    <span>{formatCurrency(viewingOrder.grand_total ?? viewingOrder.total_amount)}</span>
                                </div>
                            </div>
                        )}
                    </DialogContent>
                )}
            </Dialog>
        </AppLayout>
    );
}
