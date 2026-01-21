<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, XCircle, User, FileText, CheckSquare, Square } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { useToast } from '@/components/ui/toast/useToast';
import { usePermission } from '@/composables/usePermission';

const { toast } = useToast();
const { canApprove, canReject } = usePermission();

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
    { title: 'Persetujuan Pengajuan', href: `/laporan-keuangan/templates/${props.template.id}/approval` },
];

// Data sudah di-filter di backend, langsung ambil
const pendingLaporanDatas = computed(() => {
    return props.laporan_datas || [];
});

// Format tanggal
const formatTanggal = (dateString?: string) => {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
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

// Format value - check if it's a number with more than 3 digits, format as currency
const formatValue = (value: any): string => {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    
    const numValue = Number(value);
    if (!isNaN(numValue) && numValue.toString().replace(/[^0-9]/g, '').length > 3) {
        return formatCurrency(numValue);
    }
    
    return String(value);
};

// Check if value is an image (base64 or URL)
const isImage = (value: any): boolean => {
    if (typeof value !== 'string') return false;
    return value.startsWith('data:image/') || 
           value.startsWith('http://') || 
           value.startsWith('https://') ||
           /\.(jpg|jpeg|png|gif|webp)$/i.test(value);
};

// Approve data
const approving = ref<number | null>(null);
const approveData = async (dataId: number) => {
    if (!canApprove.value) {
        toast({ title: 'Anda tidak memiliki permission untuk approve', variant: 'destructive' });
        return;
    }

    approving.value = dataId;
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/approve-data/${dataId}`, {}, {
        onSuccess: () => {
            toast({ title: 'Pengajuan berhasil disetujui', variant: 'success' });
            router.reload();
        },
        onError: (errors) => {
            console.error('Error approving:', errors);
            toast({ title: 'Gagal menyetujui pengajuan', variant: 'destructive' });
        },
        onFinish: () => {
            approving.value = null;
        },
    });
};

// Bulk selection
const selectedIds = ref<number[]>([]);
const selectAll = ref(false);

const toggleSelectAll = () => {
    if (selectAll.value) {
        // Jika sudah semua terpilih, deselect semua
        selectedIds.value = [];
        selectAll.value = false;
    } else {
        // Jika belum semua terpilih, select semua
        selectedIds.value = pendingLaporanDatas.value.map(data => data.id);
        selectAll.value = true;
    }
};

const toggleSelect = (id: number) => {
    const index = selectedIds.value.indexOf(id);
    if (index > -1) {
        selectedIds.value.splice(index, 1);
    } else {
        selectedIds.value.push(id);
    }
    // Update selectAll based on current selection
    selectAll.value = selectedIds.value.length === pendingLaporanDatas.value.length;
};

// Watch selectedIds to update selectAll
watch(selectedIds, (newVal) => {
    selectAll.value = newVal.length === pendingLaporanDatas.value.length && pendingLaporanDatas.value.length > 0;
}, { deep: true });

// Bulk approve
const bulkApproving = ref(false);
const bulkApprove = async () => {
    if (!canApprove.value) {
        toast({ title: 'Anda tidak memiliki permission untuk approve', variant: 'destructive' });
        return;
    }

    if (selectedIds.value.length === 0) {
        toast({ title: 'Pilih minimal satu pengajuan untuk disetujui', variant: 'destructive' });
        return;
    }

    bulkApproving.value = true;
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/bulk-approve-data`, {
        ids: selectedIds.value,
    }, {
        onSuccess: () => {
            toast({ title: `${selectedIds.value.length} pengajuan berhasil disetujui`, variant: 'success' });
            selectedIds.value = [];
            selectAll.value = false;
            router.reload();
        },
        onError: (errors) => {
            console.error('Error bulk approving:', errors);
            toast({ title: 'Gagal menyetujui pengajuan', variant: 'destructive' });
        },
        onFinish: () => {
            bulkApproving.value = false;
        },
    });
};

// Bulk reject
const bulkRejecting = ref(false);
const showBulkRejectDialog = ref(false);
const bulkRejectReason = ref('');

const openBulkRejectDialog = () => {
    if (!canReject.value) {
        toast({ title: 'Anda tidak memiliki permission untuk reject', variant: 'destructive' });
        return;
    }

    if (selectedIds.value.length === 0) {
        toast({ title: 'Pilih minimal satu pengajuan untuk ditolak', variant: 'destructive' });
        return;
    }

    bulkRejectReason.value = '';
    showBulkRejectDialog.value = true;
};

const bulkReject = async () => {
    if (!bulkRejectReason.value.trim()) {
        toast({ title: 'Alasan penolakan wajib diisi', variant: 'destructive' });
        return;
    }

    bulkRejecting.value = true;
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/bulk-reject-data`, {
        ids: selectedIds.value,
        rejection_reason: bulkRejectReason.value.trim(),
    }, {
        onSuccess: () => {
            toast({ title: `${selectedIds.value.length} pengajuan ditolak`, variant: 'success' });
            showBulkRejectDialog.value = false;
            bulkRejectReason.value = '';
            selectedIds.value = [];
            selectAll.value = false;
            router.reload();
        },
        onError: (errors) => {
            console.error('Error bulk rejecting:', errors);
            toast({ title: 'Gagal menolak pengajuan', variant: 'destructive' });
        },
        onFinish: () => {
            bulkRejecting.value = false;
        },
    });
};

// Reject data (single)
const rejecting = ref<number | null>(null);
const showRejectDialog = ref(false);
const rejectReason = ref('');
const selectedRejectId = ref<number | null>(null);
const openRejectDialog = (dataId: number) => {
    if (!canReject.value) {
        toast({ title: 'Anda tidak memiliki permission untuk reject', variant: 'destructive' });
        return;
    }
    selectedRejectId.value = dataId;
    rejectReason.value = '';
    showRejectDialog.value = true;
};

const rejectData = async () => {
    if (!selectedRejectId.value || !rejectReason.value.trim()) {
        toast({ title: 'Alasan penolakan wajib diisi', variant: 'destructive' });
        return;
    }

    rejecting.value = selectedRejectId.value;
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/reject-data/${selectedRejectId.value}`, {
        rejection_reason: rejectReason.value.trim(),
    }, {
        onSuccess: () => {
            toast({ title: 'Pengajuan ditolak', variant: 'success' });
            showRejectDialog.value = false;
            rejectReason.value = '';
            selectedRejectId.value = null;
            router.reload();
        },
        onError: (errors) => {
            console.error('Error rejecting:', errors);
            toast({ title: 'Gagal menolak pengajuan', variant: 'destructive' });
        },
        onFinish: () => {
            rejecting.value = null;
        },
    });
};

const handleBack = () => {
    router.visit('/laporan-keuangan/templates');
};
</script>

<template>
    <Head :title="`Persetujuan Pengajuan - ${template.title}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-foreground">Persetujuan Pengajuan</h1>
                    <p class="text-sm text-muted-foreground mt-2">{{ template.title }}</p>
                </div>
                <Button variant="secondary" @click="handleBack">
                    <ArrowLeft class="h-4 w-4 mr-2" />
                    Kembali
                </Button>
            </div>

            <!-- Summary -->
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Pengajuan Data Pending</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-yellow-600">{{ pendingLaporanDatas.length }}</div>
                </CardContent>
            </Card>

            <!-- Pengajuan Data Laporan -->
            <Card v-if="pendingLaporanDatas.length > 0">
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <CardTitle>Pengajuan Data Laporan ({{ pendingLaporanDatas.length }})</CardTitle>
                        <div v-if="(canApprove || canReject) && pendingLaporanDatas.length > 0" class="flex items-center gap-3">
                            <!-- Select All Checkbox -->
                            <div class="flex items-center gap-2">
                                <button 
                                    @click="toggleSelectAll"
                                    class="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                                >
                                    <CheckSquare v-if="selectAll" class="h-4 w-4" />
                                    <Square v-else class="h-4 w-4" />
                                    <span>Pilih Semua ({{ selectedIds.length }})</span>
                                </button>
                            </div>
                            <!-- Bulk Actions -->
                            <div v-if="selectedIds.length > 0" class="flex gap-2">
                                <Button
                                    v-if="canApprove"
                                    @click="bulkApprove"
                                    :disabled="bulkApproving"
                                    variant="outline"
                                    size="sm"
                                    class="text-green-600 border-green-600 hover:bg-green-50"
                                >
                                    <CheckCircle2 class="h-4 w-4 mr-2" />
                                    {{ bulkApproving ? 'Menyetujui...' : `Setujui (${selectedIds.length})` }}
                                </Button>
                                <Button
                                    v-if="canReject"
                                    @click="openBulkRejectDialog"
                                    :disabled="bulkRejecting"
                                    variant="outline"
                                    size="sm"
                                    class="text-red-600 border-red-600 hover:bg-red-50"
                                >
                                    <XCircle class="h-4 w-4 mr-2" />
                                    Tolak ({{ selectedIds.length }})
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="space-y-4">
                        <div v-for="data in pendingLaporanDatas" :key="data.id" class="border rounded-lg p-4 space-y-3">
                            <!-- Checkbox Selection -->
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <button 
                                        @click="toggleSelect(data.id)"
                                        class="flex items-center"
                                    >
                                        <CheckSquare v-if="selectedIds.includes(data.id)" class="h-5 w-5 text-primary" />
                                        <Square v-else class="h-5 w-5 text-muted-foreground" />
                                    </button>
                                    <div class="flex items-center gap-2">
                                        <User class="h-4 w-4 text-muted-foreground" />
                                        <span class="font-medium">{{ data.created_by_user?.name || 'Unknown' }}</span>
                                        <Badge variant="secondary">Pending</Badge>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <Button
                                        v-if="canApprove"
                                        @click="approveData(data.id)"
                                        :disabled="approving === data.id || bulkApproving"
                                        variant="outline"
                                        size="sm"
                                        class="text-green-600 border-green-600 hover:bg-green-50"
                                    >
                                        <CheckCircle2 class="h-4 w-4 mr-2" />
                                        {{ approving === data.id ? 'Menyetujui...' : 'Setujui' }}
                                    </Button>
                                    <Button
                                        v-if="canReject"
                                        @click="openRejectDialog(data.id)"
                                        :disabled="rejecting === data.id || bulkRejecting"
                                        variant="outline"
                                        size="sm"
                                        class="text-red-600 border-red-600 hover:bg-red-50"
                                    >
                                        <XCircle class="h-4 w-4 mr-2" />
                                        Tolak
                                    </Button>
                                </div>
                            </div>
                            <!-- Tanggal Transaksi, Kategori, Tanggal Submit - tetap di 1 row dengan banyak columns -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm border-b pb-3">
                                <div>
                                    <span class="text-muted-foreground block mb-1">Tanggal Transaksi:</span>
                                    <p class="font-medium">{{ formatTanggal(data.tanggal_transaksi) }}</p>
                                </div>
                                <div>
                                    <span class="text-muted-foreground block mb-1">Kategori:</span>
                                    <p class="font-medium">{{ data.laporan_kategori?.nama_kategori || '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-muted-foreground block mb-1">Tanggal Submit:</span>
                                    <p class="font-medium">{{ formatTanggal(data.submitted_at) }}</p>
                                </div>
                            </div>
                            
                            <div class="space-y-3 text-sm pt-3">
                                <div v-for="(value, key) in data.data_json" :key="key" class="space-y-1">
                                    <span class="text-muted-foreground block capitalize font-medium">{{ key.replace(/_/g, ' ') }}:</span>
                                    <!-- Check if value is an image -->
                                    <div v-if="isImage(value)" class="mt-2">
                                        <img 
                                            :src="value" 
                                            :alt="key.replace(/_/g, ' ')" 
                                            class="max-w-full max-h-64 object-contain rounded-lg border border-border shadow-sm"
                                            @error="($event.target as HTMLImageElement).style.display = 'none'"
                                        />
                                    </div>
                                    <!-- Check if value is a number with more than 3 digits -->
                                    <p v-else class="font-medium text-foreground">{{ formatValue(value) }}</p>
                                </div>
                            </div>
                            
                            <!-- Keterangan jika ada -->
                            <div v-if="data.keterangan" class="text-sm pt-3 border-t">
                                <span class="text-muted-foreground block mb-1 font-medium">Keterangan:</span>
                                <p class="font-medium text-foreground">{{ data.keterangan }}</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Empty State -->
            <Card v-if="pendingLaporanDatas.length === 0">
                <CardContent class="text-center py-12">
                    <FileText class="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                    <p class="text-muted-foreground">Tidak ada pengajuan yang menunggu persetujuan</p>
                </CardContent>
            </Card>

            <!-- Single Reject Dialog -->
            <Dialog v-model:open="showRejectDialog">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tolak Pengajuan</DialogTitle>
                        <DialogDescription>
                            Silakan masukkan alasan penolakan pengajuan ini. Alasan ini akan dilihat oleh user yang mengajukan.
                        </DialogDescription>
                    </DialogHeader>
                    <div class="space-y-4 py-4">
                        <div>
                            <label class="text-sm font-medium text-foreground mb-2 block">Alasan Penolakan *</label>
                            <textarea
                                v-model="rejectReason"
                                rows="4"
                                class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-ring"
                                placeholder="Masukkan alasan penolakan..."
                            ></textarea>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" @click="showRejectDialog = false">Batal</Button>
                        <Button variant="destructive" @click="rejectData" :disabled="rejecting || !rejectReason.trim()">
                            {{ rejecting ? 'Menolak...' : 'Tolak' }}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <!-- Bulk Reject Dialog -->
            <Dialog v-model:open="showBulkRejectDialog">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tolak {{ selectedIds.length }} Pengajuan</DialogTitle>
                        <DialogDescription>
                            Silakan masukkan alasan penolakan untuk {{ selectedIds.length }} pengajuan yang dipilih. Alasan ini akan dilihat oleh user yang mengajukan.
                        </DialogDescription>
                    </DialogHeader>
                    <div class="space-y-4 py-4">
                        <div>
                            <label class="text-sm font-medium text-foreground mb-2 block">Alasan Penolakan *</label>
                            <textarea
                                v-model="bulkRejectReason"
                                rows="4"
                                class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-ring"
                                placeholder="Masukkan alasan penolakan..."
                            ></textarea>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" @click="showBulkRejectDialog = false">Batal</Button>
                        <Button variant="destructive" @click="bulkReject" :disabled="bulkRejecting || !bulkRejectReason.trim()">
                            {{ bulkRejecting ? 'Menolak...' : `Tolak ${selectedIds.length} Pengajuan` }}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>
