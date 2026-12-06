import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, CheckCircle2, Eye, PackageCheck, Pencil, Search, Truck } from 'lucide-react';
import { useState, type FormEvent } from 'react';

type DeliveryStatus = 'scheduled' | 'in_transit' | 'delivered' | 'rescheduled' | 'cancelled';

interface Delivery {
    id: number;
    laundry_order_id: number;
    delivery_date: string | null;
    delivery_status: DeliveryStatus;
    delivery_address: string | null;
    delivered_at: string | null;
    updated_at: string | null;
    order?: {
        id: number;
        status?: string | null;
        pickup_date?: string | null;
        total_amount?: string | number | null;
        customer?: { name?: string | null; phone?: string | null; address?: string | null } | null;
        order_details?: {
            id: number;
            weight: string | number;
            subtotal: string | number;
            service_type?: { name?: string | null } | null;
        }[];
    } | null;
}

interface DeliveriesProps {
    deliveries: {
        data: Delivery[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
    summary: {
        totalDeliveries: number;
        scheduled: number;
        inTransit: number;
        delivered: number;
    };
    filters: {
        search: string;
        status: string;
    };
}

const statuses: DeliveryStatus[] = ['scheduled', 'in_transit', 'delivered', 'rescheduled', 'cancelled'];
const statusStyles: Record<DeliveryStatus, string> = {
    scheduled: 'border-amber-200 bg-amber-50 text-amber-700',
    rescheduled: 'border-violet-200 bg-violet-50 text-violet-700',
    in_transit: 'border-blue-200 bg-blue-50 text-blue-700',
    delivered: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    cancelled: 'border-destructive/20 bg-destructive/10 text-destructive',
};

function formatStatus(status: string) {
    return status
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

function formatDate(value: string | null) {
    if (!value) return '—';

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' }).format(date);
}

function formatDateTime(value: string | null) {
    if (!value) return '—';

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

function formatCurrency(value: string | number | null | undefined) {
    const amount = Number(value ?? 0);
    return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number.isFinite(amount) ? amount : 0);
}

function DeliveryRow({ delivery, onView, onEdit }: { delivery: Delivery; onView: () => void; onEdit: () => void }) {
    const [deliveryStatus, setDeliveryStatus] = useState<DeliveryStatus>(delivery.delivery_status);
    const [processing, setProcessing] = useState(false);
    const [statusError, setStatusError] = useState<string | null>(null);

    const saveStatus = (value: DeliveryStatus) => {
        const previousStatus = deliveryStatus;
        setDeliveryStatus(value);
        setProcessing(true);
        setStatusError(null);
        router.patch(
            `/deliveries/${delivery.id}`,
            { delivery_status: value },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setDeliveryStatus(previousStatus);
                    setStatusError(errors.delivery_status ?? 'Unable to update delivery status.');
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <TableRow>
            <TableCell className="pl-6 font-medium">#{delivery.laundry_order_id}</TableCell>
            <TableCell>
                <p className="font-medium">{delivery.order?.customer?.name || 'Unknown customer'}</p>
                <p className="text-muted-foreground text-xs">{delivery.order?.customer?.phone || 'Contact not recorded'}</p>
                <p className="text-muted-foreground line-clamp-2 max-w-xs text-xs">
                    {delivery.delivery_address || delivery.order?.customer?.address || 'Address not recorded'}
                </p>
            </TableCell>
            <TableCell>{formatDate(delivery.delivery_date)}</TableCell>
            <TableCell>
                <div className="flex min-w-40 flex-col items-start gap-2">
                    <Badge variant="outline" className={statusStyles[deliveryStatus]}>
                        {formatStatus(deliveryStatus)}
                    </Badge>
                    <Select value={deliveryStatus} onValueChange={saveStatus} disabled={processing}>
                        <SelectTrigger aria-label={`Update status for order #${delivery.laundry_order_id}`} className="h-8">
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
                    {statusError && <p className="text-destructive text-xs">{statusError}</p>}
                </div>
            </TableCell>
            <TableCell className="pr-6">
                <div className="flex justify-end gap-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label={`View delivery for order #${delivery.laundry_order_id}`}
                        onClick={onView}
                    >
                        <Eye aria-hidden="true" />
                    </Button>
                    <Button type="button" variant="ghost" size="icon" aria-label={`Reschedule order #${delivery.laundry_order_id}`} onClick={onEdit}>
                        <Pencil aria-hidden="true" />
                    </Button>
                </div>
            </TableCell>
        </TableRow>
    );
}

export default function Index({ deliveries, summary, filters }: DeliveriesProps) {
    const [search, setSearch] = useState(filters.search);
    const [statusFilter, setStatusFilter] = useState(filters.status || 'all');
    const [viewingDelivery, setViewingDelivery] = useState<Delivery | null>(null);
    const [editingDelivery, setEditingDelivery] = useState<Delivery | null>(null);
    const [deliveryDate, setDeliveryDate] = useState('');
    const [dateError, setDateError] = useState<string | null>(null);
    const [savingDate, setSavingDate] = useState(false);

    const applyFilters = (event?: FormEvent<HTMLFormElement>, status = statusFilter) => {
        event?.preventDefault();
        router.get('/deliveries', { search, status: status === 'all' ? '' : status }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const openEditor = (delivery: Delivery) => {
        setEditingDelivery(delivery);
        setDeliveryDate(delivery.delivery_date?.slice(0, 10) ?? '');
        setDateError(null);
    };

    const saveDate = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!editingDelivery) return;

        setSavingDate(true);
        setDateError(null);
        router.patch(
            `/deliveries/${editingDelivery.id}`,
            { delivery_date: deliveryDate },
            {
                preserveScroll: true,
                onSuccess: () => setEditingDelivery(null),
                onError: (errors) => setDateError(errors.delivery_date ?? 'Unable to update the delivery date.'),
                onFinish: () => setSavingDate(false),
            },
        );
    };

    const summaryCards = [
        { title: 'Total deliveries', value: summary.totalDeliveries, icon: Truck },
        { title: 'Scheduled', value: summary.scheduled, icon: CalendarClock },
        { title: 'In transit', value: summary.inTransit, icon: PackageCheck },
        { title: 'Delivered', value: summary.delivered, icon: CheckCircle2 },
    ];

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Deliveries', href: '/deliveries' },
            ]}
        >
            <Head title="Deliveries" />
            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="space-y-1">
                    <p className="text-primary text-sm font-medium">DELIVERY MANAGEMENT</p>
                    <h1 className="text-3xl font-semibold tracking-tight">Deliveries</h1>
                    <p className="text-muted-foreground text-sm">Track, reschedule, and update laundry deliveries.</p>
                </div>

                <section aria-label="Delivery summary" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {summaryCards.map(({ title, value, icon: Icon }) => (
                        <Card key={title}>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardDescription className="font-medium">{title}</CardDescription>
                                <div className="bg-primary/10 text-primary rounded-lg p-2">
                                    <Icon aria-hidden="true" className="size-5" />
                                </div>
                            </CardHeader>
                            <CardContent>
                                <CardTitle className="text-3xl font-semibold">{value}</CardTitle>
                            </CardContent>
                        </Card>
                    ))}
                </section>

                <Card>
                    <CardHeader className="border-b px-5 py-4 sm:px-6">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <CardTitle className="text-base">All deliveries</CardTitle>
                                <CardDescription>
                                    {deliveries.total} {deliveries.total === 1 ? 'delivery' : 'deliveries'} match your filters
                                </CardDescription>
                            </div>
                            <form onSubmit={applyFilters} className="flex flex-col gap-2 sm:flex-row">
                                <div className="relative">
                                    <Search aria-hidden="true" className="text-muted-foreground absolute top-2.5 left-3 size-4" />
                                    <Input
                                        aria-label="Search order ID or customer"
                                        className="pl-9 sm:w-64"
                                        placeholder="Order ID or customer"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                    />
                                </div>
                                <Select
                                    value={statusFilter}
                                    onValueChange={(value) => {
                                        setStatusFilter(value);
                                        applyFilters(undefined, value);
                                    }}
                                >
                                    <SelectTrigger aria-label="Filter by delivery status" className="sm:w-44">
                                        <SelectValue placeholder="All statuses" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">All statuses</SelectItem>
                                        {statuses.map((status) => (
                                            <SelectItem key={status} value={status}>
                                                {formatStatus(status)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <Button type="submit" variant="outline">
                                    Search
                                </Button>
                            </form>
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        {deliveries.data.length === 0 ? (
                            <div className="flex flex-col items-center px-6 py-16 text-center">
                                <div className="bg-muted text-muted-foreground mb-4 rounded-full p-4">
                                    <Truck aria-hidden="true" className="size-7" />
                                </div>
                                <h2 className="text-base font-semibold">No deliveries found</h2>
                                <p className="text-muted-foreground mt-1 max-w-sm text-sm">
                                    Deliveries are created automatically with new laundry orders. Try changing your search or status filter.
                                </p>
                            </div>
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="pl-6">Order ID</TableHead>
                                                <TableHead>Customer details</TableHead>
                                                <TableHead>Delivery date</TableHead>
                                                <TableHead>Delivery status</TableHead>
                                                <TableHead className="pr-6 text-right">Actions</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {deliveries.data.map((delivery) => (
                                                <DeliveryRow
                                                    key={delivery.id}
                                                    delivery={delivery}
                                                    onView={() => setViewingDelivery(delivery)}
                                                    onEdit={() => openEditor(delivery)}
                                                />
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                                {deliveries.last_page > 1 && (
                                    <div className="flex items-center justify-between border-t px-5 py-4 sm:px-6">
                                        {deliveries.prev_page_url ? (
                                            <Button asChild variant="outline" size="sm">
                                                <Link href={deliveries.prev_page_url} preserveScroll>
                                                    Previous
                                                </Link>
                                            </Button>
                                        ) : (
                                            <Button variant="outline" size="sm" disabled>
                                                Previous
                                            </Button>
                                        )}
                                        <span className="text-muted-foreground text-sm">
                                            Page {deliveries.current_page} of {deliveries.last_page}
                                        </span>
                                        {deliveries.next_page_url ? (
                                            <Button asChild variant="outline" size="sm">
                                                <Link href={deliveries.next_page_url} preserveScroll>
                                                    Next
                                                </Link>
                                            </Button>
                                        ) : (
                                            <Button variant="outline" size="sm" disabled>
                                                Next
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </main>

            <Dialog open={viewingDelivery !== null} onOpenChange={(open) => !open && setViewingDelivery(null)}>
                {viewingDelivery && (
                    <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-xl">
                        <DialogHeader>
                            <DialogTitle>Delivery for order #{viewingDelivery.laundry_order_id}</DialogTitle>
                            <DialogDescription>Current delivery and customer details.</DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p className="text-muted-foreground text-sm">Customer</p>
                                <p className="font-medium">{viewingDelivery.order?.customer?.name || 'Unknown customer'}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Contact number</p>
                                <p className="font-medium">{viewingDelivery.order?.customer?.phone || '—'}</p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-muted-foreground text-sm">Delivery address</p>
                                <p className="font-medium">
                                    {viewingDelivery.delivery_address || viewingDelivery.order?.customer?.address || 'Address not recorded'}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Delivery date</p>
                                <p className="font-medium">{formatDate(viewingDelivery.delivery_date)}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Delivery status</p>
                                <Badge variant="outline" className={statusStyles[viewingDelivery.delivery_status]}>
                                    {formatStatus(viewingDelivery.delivery_status)}
                                </Badge>
                            </div>
                            {viewingDelivery.delivered_at && (
                                <div>
                                    <p className="text-muted-foreground text-sm">Delivered at</p>
                                    <p className="font-medium">{formatDateTime(viewingDelivery.delivered_at)}</p>
                                </div>
                            )}
                            <div>
                                <p className="text-muted-foreground text-sm">Laundry status</p>
                                <p className="font-medium">{formatStatus(viewingDelivery.order?.status ?? 'pending')}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-sm">Order total</p>
                                <p className="font-medium">{formatCurrency(viewingDelivery.order?.total_amount)}</p>
                            </div>
                        </div>
                        {viewingDelivery.order?.order_details && viewingDelivery.order.order_details.length > 0 && (
                            <div className="space-y-2 border-t pt-4">
                                <h2 className="text-sm font-semibold">Service items</h2>
                                {viewingDelivery.order.order_details.map((item) => (
                                    <div key={item.id} className="flex justify-between gap-4 text-sm">
                                        <span>
                                            {item.service_type?.name ?? 'Laundry service'} · {item.weight} kg
                                        </span>
                                        <span>{formatCurrency(item.subtotal)}</span>
                                    </div>
                                ))}
                            </div>
                        )}
                        <p className="text-muted-foreground border-t pt-3 text-xs">Last updated {formatDateTime(viewingDelivery.updated_at)}</p>
                    </DialogContent>
                )}
            </Dialog>

            <Dialog open={editingDelivery !== null} onOpenChange={(open) => !open && setEditingDelivery(null)}>
                {editingDelivery && (
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Reschedule order #{editingDelivery.laundry_order_id}</DialogTitle>
                            <DialogDescription>
                                A changed date marks scheduled deliveries as Rescheduled; delivered or cancelled statuses are retained.
                            </DialogDescription>
                        </DialogHeader>
                        <form onSubmit={saveDate} className="space-y-4">
                            <div className="space-y-2">
                                <Label htmlFor="delivery_date">Delivery date</Label>
                                <Input
                                    id="delivery_date"
                                    type="date"
                                    min={new Date().toISOString().slice(0, 10)}
                                    value={deliveryDate}
                                    onChange={(event) => setDeliveryDate(event.target.value)}
                                    aria-invalid={Boolean(dateError)}
                                    required
                                />
                                {dateError && <p className="text-destructive text-sm">{dateError}</p>}
                            </div>
                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" onClick={() => setEditingDelivery(null)}>
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={savingDate}>
                                    {savingDate ? 'Saving…' : 'Save new date'}
                                </Button>
                            </div>
                        </form>
                    </DialogContent>
                )}
            </Dialog>
        </AppLayout>
    );
}
