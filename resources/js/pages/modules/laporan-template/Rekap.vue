<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, FileText, User, CheckCircle2, XCircle, Clock, Edit } from 'lucide-vue-next';
import { computed } from 'vue';
import { usePermission } from '@/composables/usePermission';

const { canRekap } = usePermission();

const props = defineProps<{
    template: {
        id: number;
        title: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    };
    laporan_datas?: Array<{
        id: number;
        laporan_kategori_id: number;
        tanggal_transaksi: string;
        data_json: Record<string, any>;
        keterangan?: string;
        status?: 'draft' | 'pending' | 'approved' | 'rejected';
        submitted_at?: string;
        approved_at?: string;
        rejected_at?: string;
        rejection_reason?: string;
        laporan_kategori?: {
            id: number;
            nama_kategori: string;
        };
        created_by_user?: {
            id: number;
            name: string;
        };
        approved_by_user?: {
            id: number;
            name: string;
        };
        rejected_by_user?: {
            id: number;
            name: string;
        };
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' },
    { title: 'Tabel Laporan', href: `/laporan-keuangan/templates/${props.template.id}/tabel` },
    { title: 'Rekap Pengajuan', href: `/laporan-keuangan/templates/${props.template.id}/rekap` },
];

// Format tanggal
const formatTanggal = (dateString?: string) => {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return dateString;
    }
};

// Format currency
const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(value);
};

// Get status badge variant
const getStatusBadge = (status?: string) => {
    switch (status) {
        case 'approved':
            return { variant: 'default' as const, class: 'bg-green-100 text-green-800 border-green-200' };
        case 'rejected':
            return { variant: 'destructive' as const, class: 'bg-red-100 text-red-800 border-red-200' };
        case 'pending':
            return { variant: 'secondary' as const, class: 'bg-yellow-100 text-yellow-800 border-yellow-200' };
        case 'draft':
        default:
            return { variant: 'outline' as const, class: 'bg-gray-100 text-gray-800 border-gray-200' };
    }
};

// Get status label
const getStatusLabel = (status?: string) => {
    switch (status) {
        case 'approved':
            return 'Disetujui';
        case 'rejected':
            return 'Ditolak';
        case 'pending':
            return 'Menunggu';
        case 'draft':
        default:
            return 'Draft';
    }
};

// Group data by user
const groupedByUser = computed(() => {
    const groups: Record<string, {
        user: { id: number; name: string };
        laporan_datas: typeof props.laporan_datas;
    }> = {};

    // Group laporan_datas
    props.laporan_datas?.forEach((data) => {
        const userId = data.created_by_user?.id || 0;
        const userName = data.created_by_user?.name || 'Unknown';
        const key = `${userId}_${userName}`;

        if (!groups[key]) {
            groups[key] = {
                user: { id: userId, name: userName },
                laporan_datas: [],
            };
        }
        groups[key].laporan_datas?.push(data);
    });

    return Object.values(groups);
});

const handleBack = () => {
    router.visit(`/laporan-keuangan/templates/${props.template.id}/tabel`);
};
</script>

<template>
    <Head :title="`Rekap Pengajuan - ${template.title}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-foreground">Rekap Pengajuan</h1>
                    <p class="text-sm text-muted-foreground mt-2">{{ template.title }}</p>
                </div>
                <Button variant="secondary" @click="handleBack">
                    <ArrowLeft class="h-4 w-4 mr-2" />
                    Kembali ke Tabel
                </Button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Pengajuan</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">
                            {{ laporan_datas?.length || 0 }}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Pending</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-yellow-600">
                            {{ (laporan_datas || []).filter(d => d.status === 'pending').length }}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Disetujui</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-green-600">
                            {{ (laporan_datas || []).filter(d => d.status === 'approved').length }}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Ditolak</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-red-600">
                            {{ (laporan_datas || []).filter(d => d.status === 'rejected').length }}
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Grouped by User -->
            <div class="space-y-6">
                <div v-for="(group, index) in groupedByUser" :key="index" class="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2">
                                <User class="h-5 w-5" />
                                {{ group.user.name }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <!-- Laporan Data -->
                            <div v-if="group.laporan_datas && group.laporan_datas.length > 0">
                                <h3 class="text-lg font-semibold mb-3">Data Laporan ({{ group.laporan_datas.length }})</h3>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse">
                                        <thead>
                                            <tr class="bg-muted border-b">
                                                <th class="px-4 py-2 text-left text-sm font-semibold">Tanggal</th>
                                                <th class="px-4 py-2 text-left text-sm font-semibold">Kategori</th>
                                                <th class="px-4 py-2 text-left text-sm font-semibold">Status</th>
                                                <th class="px-4 py-2 text-left text-sm font-semibold">Tanggal Submit</th>
                                                <th class="px-4 py-2 text-left text-sm font-semibold">Approved/Rejected By</th>
                                                <th class="px-4 py-2 text-left text-sm font-semibold">Alasan Penolakan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="data in group.laporan_datas" :key="data.id" class="border-b hover:bg-muted/50">
                                                <td class="px-4 py-2 text-sm">{{ formatTanggal(data.tanggal_transaksi) }}</td>
                                                <td class="px-4 py-2 text-sm">{{ data.laporan_kategori?.nama_kategori || '-' }}</td>
                                                <td class="px-4 py-2 text-sm">
                                                    <span :class="['px-2 py-1 text-xs font-medium rounded border', getStatusBadge(data.status).class]">
                                                        {{ getStatusLabel(data.status) }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 text-sm">{{ formatTanggal(data.submitted_at) }}</td>
                                                <td class="px-4 py-2 text-sm">
                                                    <span v-if="data.approved_by_user">
                                                        <CheckCircle2 class="h-4 w-4 inline text-green-600 mr-1" />
                                                        {{ data.approved_by_user.name }} ({{ formatTanggal(data.approved_at) }})
                                                    </span>
                                                    <span v-else-if="data.rejected_by_user">
                                                        <XCircle class="h-4 w-4 inline text-red-600 mr-1" />
                                                        {{ data.rejected_by_user.name }} ({{ formatTanggal(data.rejected_at) }})
                                                    </span>
                                                    <span v-else>-</span>
                                                </td>
                                                <td class="px-4 py-2 text-sm text-red-600">
                                                    {{ data.rejection_reason || '-' }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Empty state -->
                            <div v-if="!group.laporan_datas || group.laporan_datas.length === 0" class="text-center py-8 text-muted-foreground">
                                Tidak ada data pengajuan
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Empty state for all -->
                <Card v-if="groupedByUser.length === 0">
                    <CardContent class="text-center py-12">
                        <FileText class="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                        <p class="text-muted-foreground">Belum ada pengajuan yang dikirim</p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
