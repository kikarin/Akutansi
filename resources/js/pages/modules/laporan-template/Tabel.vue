<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Save, Trash2, X, Download, TrendingDown, TrendingUp, Wallet, Send, CheckCircle2, XCircle, FileText } from 'lucide-vue-next';
import { computed, ref, onMounted, onUnmounted, nextTick } from 'vue';
import { useToast } from '@/components/ui/toast/useToast';
import TabsContainer from '../base-page/TabsContainer.vue';
import UangMasuk from './UangMasuk.vue';
import { usePermission } from '@/composables/usePermission';
import axios from 'axios';

const { toast } = useToast();
const { canEdit, canDelete, canTabel, canInputUang, canApprove, canReject, canRekap } = usePermission();

// Check if user can edit tabel (has Tabel permission)
const canEditTabel = computed(() => canTabel.value);

// Active tab
const activeTab = ref('uang-keluar');
const uangMasukRef = ref<InstanceType<typeof UangMasuk> | null>(null);

// Tab definitions
const tabs = [
    { key: 'uang-keluar', label: 'Uang Keluar', icon: TrendingDown },
    { key: 'uang-masuk', label: 'Uang Masuk', icon: TrendingUp },
    { key: 'sisa-saldo', label: 'Sisa Saldo', icon: Wallet },
];

// Ref untuk tracking fokus saat ini
const activeKategoriId = ref<number | null>(null);
const activeRowIndex = ref<number>(-1);
const activeColIndex = ref<number>(-1);
const tableRef = ref<HTMLElement | null>(null);

// Bulk delete state
const selectedRows = ref<number[]>([]);
const deleting = ref(false);
const showBulkDeleteDialog = ref(false);

const props = defineProps<{
    template: {
        id: number;
        title: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
        deskripsi?: string;
        kategoris?: Array<{
            id: number;
            nama_kategori: string;
            urutan: number;
        }>;
        columns?: Array<{
            id: number;
            nama_column: string;
            label_column: string;
            tipe_column: string;
            format_number: string;
            urutan: number;
            is_visible: boolean;
            is_required?: boolean;
        }>;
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
    uang_masuk_datas?: Array<{
        id: number;
        tanggal_transaksi: string;
        keterangan: string;
        jumlah: number;
        foto?: string;
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' },
    { title: 'Tabel Laporan', href: `/laporan-keuangan/templates/${props.template.id}/tabel` },
];

// Sort columns by urutan
const sortedColumns = computed(() => {
    if (!props.template.columns) return [];
    return [...props.template.columns]
        .filter((col) => col.is_visible)
        .sort((a, b) => a.urutan - b.urutan);
});

// Sort kategoris by urutan
const sortedKategoris = computed(() => {
    if (!props.template.kategoris) return [];
    return [...props.template.kategoris].sort((a, b) => a.urutan - b.urutan);
});

// Format periode
const periode = computed(() => {
    if (!props.template.tanggal_mulai || !props.template.tanggal_selesai) return '-';
    const mulai = new Date(props.template.tanggal_mulai).toLocaleDateString('id-ID');
    const selesai = new Date(props.template.tanggal_selesai).toLocaleDateString('id-ID');
    return `${mulai} - ${selesai}`;
});

// Uang masuk data (convert from snake_case props)
const uangMasukData = computed(() => props.uang_masuk_datas || []);

// Data structure untuk editable table
interface TableRow {
    id?: number; // ID dari database jika sudah ada
    laporan_kategori_id: number;
    tanggal_transaksi: string;
    data_json: Record<string, any>;
    isNew?: boolean; // Flag untuk baris baru
    status?: 'draft' | 'pending' | 'approved' | 'rejected';
    submitted_at?: string;
    approved_at?: string;
    rejected_at?: string;
    rejection_reason?: string;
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
}

// Format tanggal untuk input (YYYY-MM-DD) - HARUS DITEMPATKAN SEBELUM DIGUNAKAN
const formatDateForInput = (dateString: string | null | undefined): string => {
    if (!dateString) return '';
    try {
        // Jika sudah format YYYY-MM-DD, return langsung
        if (dateString.match(/^\d{4}-\d{2}-\d{2}$/)) {
            return dateString;
        }
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return '';
        return date.toISOString().split('T')[0];
    } catch {
        return '';
    }
};

// Initialize table data
const tableData = ref<TableRow[]>([]);

// Initialize dengan data yang sudah ada
if (props.laporan_datas && props.laporan_datas.length > 0) {
    tableData.value = props.laporan_datas.map((data) => ({
        id: data.id,
        laporan_kategori_id: data.laporan_kategori_id,
        tanggal_transaksi: formatDateForInput(data.tanggal_transaksi) || new Date().toISOString().split('T')[0],
        data_json: { ...data.data_json },
        isNew: false,
        status: data.status || 'draft',
        submitted_at: data.submitted_at,
        approved_at: data.approved_at,
        rejected_at: data.rejected_at,
        rejection_reason: data.rejection_reason,
        created_by_user: data.created_by_user,
        approved_by_user: data.approved_by_user,
        rejected_by_user: data.rejected_by_user,
    }));
}

// Add new row ke tanggal tertentu
const addRowToTanggal = (kategoriId: number, tanggal: string) => {
    // Cari index baris terakhir dengan tanggal yang sama di kategori ini
    let insertIndex = -1;
    for (let i = tableData.value.length - 1; i >= 0; i--) {
        if (tableData.value[i].laporan_kategori_id === kategoriId && 
            tableData.value[i].tanggal_transaksi === tanggal) {
            insertIndex = i;
            break;
        }
    }
    
    const newRow: TableRow = {
        laporan_kategori_id: kategoriId,
        tanggal_transaksi: tanggal,
        data_json: {},
        isNew: true,
    };
    
    // Initialize data_json dengan empty values untuk setiap column
    sortedColumns.value.forEach((col) => {
        newRow.data_json[col.nama_column] = '';
    });
    
    // Insert baris baru setelah baris terakhir dengan tanggal yang sama
    if (insertIndex >= 0) {
        tableData.value.splice(insertIndex + 1, 0, newRow);
    } else {
        // Fallback: push ke akhir
        tableData.value.push(newRow);
    }
};

// Add new row dengan tanggal baru
const addRowWithNewTanggal = (kategoriId: number) => {
    // Cari tanggal-tanggal yang sudah ada di kategori ini
    const rowsInKategori = getRowsForKategori(kategoriId);
    const existingTanggals = new Set(rowsInKategori.map(r => r.tanggal_transaksi));
    
    let tanggalToUse = '';
    
    if (rowsInKategori.length > 0) {
        // Cari tanggal terakhir di kategori ini dan tambah 1 hari
        const sortedTanggals = Array.from(existingTanggals).sort();
        const lastTanggal = sortedTanggals[sortedTanggals.length - 1];
        
        if (lastTanggal) {
            const lastDate = new Date(lastTanggal);
            lastDate.setDate(lastDate.getDate() + 1);
            tanggalToUse = lastDate.toISOString().split('T')[0];
            
            // Pastikan tidak melebihi tanggal_selesai
            const tanggalSelesai = formatDateForInput(props.template.tanggal_selesai);
            if (tanggalSelesai && tanggalToUse > tanggalSelesai) {
                // Jika melebihi, cari tanggal yang belum digunakan dalam range
                const tanggalMulai = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0];
                let currentDate = new Date(tanggalMulai);
                const endDate = new Date(tanggalSelesai);
                
                tanggalToUse = ''; // Reset
                while (currentDate <= endDate) {
                    const dateStr = currentDate.toISOString().split('T')[0];
                    if (!existingTanggals.has(dateStr)) {
                        tanggalToUse = dateStr;
                        break;
                    }
                    currentDate.setDate(currentDate.getDate() + 1);
                }
                
                // Jika semua tanggal sudah terpakai, gunakan tanggal terakhir + 1 (akan di-validasi oleh user)
                if (!tanggalToUse) {
                    const lastDate = new Date(sortedTanggals[sortedTanggals.length - 1]);
                    lastDate.setDate(lastDate.getDate() + 1);
                    tanggalToUse = lastDate.toISOString().split('T')[0];
                }
            }
        }
    }
    
    // Fallback: gunakan tanggal mulai atau hari ini
    if (!tanggalToUse) {
        tanggalToUse = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0];
    }
    
    const newRow: TableRow = {
        laporan_kategori_id: kategoriId,
        tanggal_transaksi: tanggalToUse,
        data_json: {},
        isNew: true,
    };
    
    // Initialize data_json dengan empty values untuk setiap column
    sortedColumns.value.forEach((col) => {
        newRow.data_json[col.nama_column] = '';
    });
    
    // Cari index terakhir dari kategori ini untuk insert di akhir kategori
    let lastIndexInKategori = -1;
    for (let i = tableData.value.length - 1; i >= 0; i--) {
        if (tableData.value[i].laporan_kategori_id === kategoriId) {
            lastIndexInKategori = i;
            break;
        }
    }
    
    if (lastIndexInKategori >= 0) {
        // Insert setelah baris terakhir dari kategori ini
        tableData.value.splice(lastIndexInKategori + 1, 0, newRow);
    } else {
        // Jika belum ada data di kategori ini, push saja
        tableData.value.push(newRow);
    }
};

// Remove row
const removeRow = (index: number) => {
    const row = tableData.value[index];
    if (row.id) {
        // Jika sudah ada di database, hapus via API
        router.delete(`/laporan-keuangan/templates/${props.template.id}/data/${row.id}`, {
            onSuccess: () => {
                tableData.value.splice(index, 1);
                // Hapus dari selected jika ada
                if (row.id && selectedRows.value.includes(row.id)) {
                    selectedRows.value = selectedRows.value.filter(id => id !== row.id);
                }
                toast({ title: 'Data berhasil dihapus', variant: 'success' });
            },
            onError: () => {
                toast({ title: 'Gagal menghapus data', variant: 'destructive' });
            },
        });
    } else {
        // Jika baru, langsung hapus dari array
        tableData.value.splice(index, 1);
        toast({ title: 'Baris dihapus', variant: 'success' });
    }
};

// Toggle select row
const toggleSelectRow = (rowId: number | undefined) => {
    if (!rowId) return; // Skip jika row belum punya ID (baru dibuat)
    
    const index = selectedRows.value.indexOf(rowId);
    if (index > -1) {
        selectedRows.value.splice(index, 1);
    } else {
        selectedRows.value.push(rowId);
    }
};

// Toggle select all rows
const toggleSelectAll = () => {
    // Hanya select rows yang sudah punya ID (sudah tersimpan di database)
    const rowsWithId = tableData.value.filter(row => row.id).map(row => row.id!);
    
    if (selectedRows.value.length === rowsWithId.length) {
        // Unselect all
        selectedRows.value = [];
    } else {
        // Select all
        selectedRows.value = [...rowsWithId];
    }
};

// Check if row is selected
const isRowSelected = (rowId: number | undefined) => {
    if (!rowId) return false;
    return selectedRows.value.includes(rowId);
};

// Check if all rows are selected
const isAllSelected = computed(() => {
    const rowsWithId = tableData.value.filter(row => row.id);
    if (rowsWithId.length === 0) return false;
    return selectedRows.value.length === rowsWithId.length && selectedRows.value.length > 0;
});

// Check if some rows are selected (indeterminate state)
const isIndeterminate = computed(() => {
    const rowsWithId = tableData.value.filter(row => row.id);
    return selectedRows.value.length > 0 && selectedRows.value.length < rowsWithId.length;
});

// Open bulk delete confirmation dialog
const openBulkDeleteDialog = () => {
    if (selectedRows.value.length === 0) {
        toast({ title: 'Pilih data yang akan dihapus', variant: 'destructive' });
        return;
    }
    showBulkDeleteDialog.value = true;
};

// Bulk delete selected rows
const bulkDeleteRows = async () => {
    deleting.value = true;
    const selectedCount = selectedRows.value.length;
    const selectedIds = [...selectedRows.value];

    try {
        const response = await axios.post(
            `/laporan-keuangan/templates/${props.template.id}/data/bulk-delete`,
            { ids: selectedIds }
        );

        if (response.data.success) {
            // Hapus rows dari tableData
            tableData.value = tableData.value.filter(row => !row.id || !selectedIds.includes(row.id));
            
            // Clear selection
            selectedRows.value = [];
            
            toast({ 
                title: response.data.message || `${selectedCount} data berhasil dihapus`, 
                variant: 'success' 
            });
            
            // Close dialog
            showBulkDeleteDialog.value = false;
            
            // Reload page untuk refresh data dari server
            router.reload();
        } else {
            toast({ 
                title: response.data.message || 'Gagal menghapus data', 
                variant: 'destructive' 
            });
            showBulkDeleteDialog.value = false;
        }
    } catch (error: any) {
        console.error('Bulk delete error:', error);
        const message = error.response?.data?.message || error.message || 'Gagal menghapus data';
        toast({ title: message, variant: 'destructive' });
        showBulkDeleteDialog.value = false;
    } finally {
        deleting.value = false;
    }
};

// Get rows for kategori
const getRowsForKategori = (kategoriId: number) => {
    return tableData.value.filter((row) => row.laporan_kategori_id === kategoriId);
};

// Group rows by tanggal dalam kategori
const getGroupedRowsByTanggal = (kategoriId: number) => {
    const rows = getRowsForKategori(kategoriId);
    const grouped: Array<{ tanggal: string; rows: TableRow[] }> = [];
    
    rows.forEach((row) => {
        const tanggal = row.tanggal_transaksi || '';
        const existingGroup = grouped.find((g) => g.tanggal === tanggal);
        
        if (existingGroup) {
            existingGroup.rows.push(row);
        } else {
            grouped.push({ tanggal, rows: [row] });
        }
    });
    
    // Sort grouped by tanggal
    grouped.sort((a, b) => {
        if (!a.tanggal) return 1;
        if (!b.tanggal) return -1;
        return a.tanggal.localeCompare(b.tanggal);
    });
    
    return grouped;
};

// Format tanggal untuk display
const formatTanggalDisplay = (tanggal: string) => {
    if (!tanggal) return '';
    try {
        const date = new Date(tanggal);
        if (isNaN(date.getTime())) return tanggal;
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    } catch {
        return tanggal;
    }
};

// Save all data
const saving = ref(false);

const saveAll = async () => {
    saving.value = true;
    
    // Prepare data untuk dikirim
    const dataToSave = tableData.value.map((row) => {
        // Pastikan tanggal_transaksi ada dan valid
        let tanggalTransaksi = row.tanggal_transaksi;
        if (!tanggalTransaksi || tanggalTransaksi === '') {
            // Jika tidak ada, gunakan tanggal hari ini
            tanggalTransaksi = new Date().toISOString().split('T')[0];
        }
        // Pastikan format tanggal benar (YYYY-MM-DD)
        if (tanggalTransaksi && !tanggalTransaksi.match(/^\d{4}-\d{2}-\d{2}$/)) {
            // Convert ke format YYYY-MM-DD jika belum
            try {
                const date = new Date(tanggalTransaksi);
                if (!isNaN(date.getTime())) {
                    tanggalTransaksi = date.toISOString().split('T')[0];
                } else {
                    // Jika parsing gagal, gunakan tanggal hari ini
                    tanggalTransaksi = new Date().toISOString().split('T')[0];
                }
            } catch {
                // Jika error, gunakan tanggal hari ini
                tanggalTransaksi = new Date().toISOString().split('T')[0];
            }
        }
        
        // Debug log
        console.log('Saving row:', {
            id: row.id,
            tanggal_transaksi: tanggalTransaksi,
            laporan_kategori_id: row.laporan_kategori_id,
        });
        
        return {
            id: row.id || null,
            laporan_template_id: props.template.id,
            laporan_kategori_id: row.laporan_kategori_id,
            tanggal_transaksi: tanggalTransaksi,
            data_json: row.data_json || {},
        };
    });
    
    console.log('Data to save:', dataToSave);
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/data/save`, {
        data: dataToSave,
    }, {
        onSuccess: (page) => {
            // Inertia akan redirect back dengan flash message
            const message = (page?.props as any)?.flash?.success || 'Data berhasil disimpan';
            toast({ title: message, variant: 'success' });
            // Reload page untuk refresh data
            router.reload();
        },
        onError: (errors) => {
            console.error('Error saving:', errors);
            toast({ title: 'Gagal menyimpan data', variant: 'destructive' });
        },
        onFinish: () => {
            saving.value = false;
        },
    });
};

// Submit data untuk approval
const submitting = ref(false);
const submitData = async () => {
    if (!canInputUang.value) {
        toast({ title: 'Anda tidak memiliki permission untuk submit', variant: 'destructive' });
        return;
    }

    submitting.value = true;
    
    const dataToSave = tableData.value.map((row) => {
        let tanggalTransaksi = row.tanggal_transaksi;
        if (!tanggalTransaksi || tanggalTransaksi === '') {
            tanggalTransaksi = new Date().toISOString().split('T')[0];
        }
        
        return {
            id: row.id || null,
            laporan_template_id: props.template.id,
            laporan_kategori_id: row.laporan_kategori_id,
            tanggal_transaksi: tanggalTransaksi,
            data_json: row.data_json || {},
        };
    });
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/submit-data`, {
        data: dataToSave,
    }, {
        onSuccess: () => {
            toast({ title: 'Pengajuan berhasil dikirim', variant: 'success' });
            router.reload();
        },
        onError: (errors) => {
            console.error('Error submitting:', errors);
            toast({ title: 'Gagal mengirim pengajuan', variant: 'destructive' });
        },
        onFinish: () => {
            submitting.value = false;
        },
    });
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

// Reject data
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

// Get status badge color
const getStatusBadgeClass = (status?: string) => {
    switch (status) {
        case 'approved':
            return 'bg-green-100 text-green-800 border-green-200';
        case 'rejected':
            return 'bg-red-100 text-red-800 border-red-200';
        case 'pending':
            return 'bg-yellow-100 text-yellow-800 border-yellow-200';
        case 'draft':
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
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

// Format value untuk display (non-editable)
const formatDisplayValue = (column: any, value: any) => {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    // Format currency
    if (column.format_number === 'currency' && ['number', 'decimal'].includes(column.tipe_column)) {
        const numValue = typeof value === 'string' ? parseFloat(value) : value;
        if (isNaN(numValue)) return value;
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
        }).format(numValue);
    }

    // Format number biasa
    if (column.format_number === 'number' && ['number', 'decimal'].includes(column.tipe_column)) {
        const numValue = typeof value === 'string' ? parseFloat(value) : value;
        if (isNaN(numValue)) return value;
        return new Intl.NumberFormat('id-ID').format(numValue);
    }

    // Format date
    if (column.tipe_column === 'date') {
        try {
            return new Date(value).toLocaleDateString('id-ID');
        } catch {
            return value;
        }
    }

    return value;
};

// Get input type berdasarkan tipe column
const getInputType = (column: any) => {
    if (column.tipe_column === 'date') return 'date';
    if (['number', 'decimal'].includes(column.tipe_column)) return 'number';
    if (['file', 'image'].includes(column.tipe_column)) return 'file';
    return 'text';
};

// Handle file upload
const handleFileUpload = async (event: Event, row: any, column: any) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    // Untuk image, create preview URL
    if (column.tipe_column === 'image' && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            row.data_json[column.nama_column] = e.target?.result as string;
        };
        reader.readAsDataURL(file);
    } else {
        // Untuk file lainnya, simpan nama file
        row.data_json[column.nama_column] = file.name;
    }
};

// Check if value is image URL
const isImageUrl = (value: string) => {
    if (!value) return false;
    return value.startsWith('data:image/') || value.startsWith('http://') || value.startsWith('https://') || value.startsWith('/storage/');
};

// Format currency input on blur
const formatCurrencyInput = (row: any, column: any) => {
    const value = row.data_json[column.nama_column];
    if (value && !isNaN(value)) {
        // Keep numeric value for storage, formatting hanya untuk display
        row.data_json[column.nama_column] = parseFloat(value);
    }
};

// Format currency untuk display
const formatCurrencyDisplay = (value: any) => {
    if (!value || isNaN(value)) return '';
    const numValue = typeof value === 'string' ? parseFloat(value) : value;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(numValue);
};

// Validasi tanggal tidak boleh di luar periode
const validateTanggal = (tanggal: string) => {
    if (!tanggal) return true;
    if (!props.template.tanggal_mulai || !props.template.tanggal_selesai) return true;
    
    const tanggalInput = new Date(tanggal);
    const tanggalMulai = new Date(props.template.tanggal_mulai);
    const tanggalSelesai = new Date(props.template.tanggal_selesai);
    
    return tanggalInput >= tanggalMulai && tanggalInput <= tanggalSelesai;
};

// Handle back dengan proper cleanup
const handleBack = () => {
    setTimeout(() => {
        router.visit('/laporan-keuangan/templates', {
            replace: true,
            preserveState: false,
            preserveScroll: false,
        });
    }, 50);
};

// Image preview modal
const showImageModal = ref(false);
const selectedImageUrl = ref('');

const openImageModal = (imageUrl: string) => {
    selectedImageUrl.value = imageUrl;
    showImageModal.value = true;
};

const closeImageModal = () => {
    showImageModal.value = false;
    selectedImageUrl.value = '';
};

// Calculate total per kategori
const getTotalPerKategori = (kategoriId: number) => {
    const rows = getRowsForKategori(kategoriId);
    let total = 0;
    
    rows.forEach((row) => {
        sortedColumns.value.forEach((column) => {
            if (column.format_number === 'currency' && ['number', 'decimal'].includes(column.tipe_column)) {
                const value = row.data_json[column.nama_column];
                if (value && !isNaN(value)) {
                    total += parseFloat(value);
                }
            }
        });
    });
    
    return total;
};

// Calculate total semua kategori (Uang Keluar)
const getTotalSemuaKategori = computed(() => {
    let total = 0;
    sortedKategoris.value.forEach((kategori) => {
        total += getTotalPerKategori(kategori.id);
    });
    return total;
});

// Calculate total uang masuk
const getTotalUangMasuk = computed(() => {
    if (!uangMasukData.value || uangMasukData.value.length === 0) return 0;
    return uangMasukData.value.reduce((sum, item) => {
        const jumlah = typeof item.jumlah === 'string' ? parseFloat(item.jumlah) : item.jumlah;
        return sum + (isNaN(jumlah) ? 0 : jumlah);
    }, 0);
});

// Calculate sisa saldo (Uang Masuk - Uang Keluar)
const getSisaSaldo = computed(() => {
    return getTotalUangMasuk.value - getTotalSemuaKategori.value;
});

// ===== EXPORT EXCEL =====

const exporting = ref(false);

// Load XLSX library dynamically
const loadXLSX = async () => {
    // @ts-ignore
    if (window.XLSX) {
        // @ts-ignore
        return window.XLSX;
    }
    
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js';
        script.onload = () => {
            // @ts-ignore
            resolve(window.XLSX);
        };
        script.onerror = () => reject(new Error('Failed to load XLSX library'));
        document.head.appendChild(script);
    });
};

// Export to Excel
const exportToExcel = async () => {
    exporting.value = true;
    
    try {
        const XLSX = await loadXLSX();
        
        // Prepare data untuk Excel
        const data: any[][] = [];
        
        // Header row
        const headerRow = ['Tanggal', ...sortedColumns.value.map(col => col.label_column)];
        data.push(headerRow);
        
        // Data rows grouped by kategori
        sortedKategoris.value.forEach((kategori) => {
            // Kategori header
            data.push([kategori.nama_kategori]);
            
            const grouped = getGroupedRowsByTanggal(kategori.id);
            
            grouped.forEach((group) => {
                group.rows.forEach((row, rowIdx) => {
                    const rowData: any[] = [];
                    
                    // Tanggal (hanya tampil di baris pertama grup)
                    if (rowIdx === 0) {
                        rowData.push(formatTanggalDisplay(group.tanggal));
                    } else {
                        rowData.push('');
                    }
                    
                    // Data columns
                    sortedColumns.value.forEach((col) => {
                        let value = row.data_json[col.nama_column];
                        
                        // Format value untuk Excel
                        if (col.tipe_column === 'image' || col.tipe_column === 'file') {
                            value = value ? 'Ada file' : '';
                        } else if (col.format_number === 'currency' && value) {
                            // Keep as number for Excel
                            value = parseFloat(value) || 0;
                        }
                        
                        rowData.push(value ?? '');
                    });
                    
                    data.push(rowData);
                });
            });
            
            // Total per kategori
            const totalKategori = getTotalPerKategori(kategori.id);
            if (totalKategori > 0) {
                const totalRow: (string | number)[] = [`Total ${kategori.nama_kategori}`];
                // Pad dengan empty cells
                for (let i = 1; i < sortedColumns.value.length; i++) {
                    totalRow.push('');
                }
                totalRow.push(totalKategori);
                data.push(totalRow);
            }
            
            // Empty row between kategoris
            data.push([]);
        });
        
        // Grand total
        if (getTotalSemuaKategori.value > 0) {
            const grandTotalRow: (string | number)[] = ['TOTAL SEMUA KATEGORI'];
            for (let i = 1; i < sortedColumns.value.length; i++) {
                grandTotalRow.push('');
            }
            grandTotalRow.push(getTotalSemuaKategori.value);
            data.push(grandTotalRow);
        }
        
        // Create workbook
        const ws = XLSX.utils.aoa_to_sheet(data);
        
        // Set column widths
        const colWidths = [{ wch: 15 }]; // Tanggal column
        sortedColumns.value.forEach((col) => {
            if (col.format_number === 'currency') {
                colWidths.push({ wch: 18 });
            } else if (col.tipe_column === 'textarea') {
                colWidths.push({ wch: 30 });
            } else {
                colWidths.push({ wch: 15 });
            }
        });
        ws['!cols'] = colWidths;
        
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Laporan');
        
        // Generate filename
        const filename = `${props.template.title.replace(/[^a-zA-Z0-9]/g, '_')}_${new Date().toISOString().split('T')[0]}.xlsx`;
        
        // Download
        XLSX.writeFile(wb, filename);
        
        toast({ title: 'Export berhasil!', variant: 'success' });
    } catch (error) {
        console.error('Export error:', error);
        toast({ title: 'Gagal export ke Excel', variant: 'destructive' });
    } finally {
        exporting.value = false;
    }
};

// ===== KEYBOARD NAVIGATION & SHORTCUTS =====

// Track fokus saat input
const setActiveFocus = (kategoriId: number, rowIdx: number, colIdx: number) => {
    activeKategoriId.value = kategoriId;
    activeRowIndex.value = rowIdx;
    activeColIndex.value = colIdx;
};

// Get column index dari input element
const getColumnIndex = (input: HTMLElement): number => {
    const td = input.closest('td');
    if (!td) return -1;
    const tr = td.closest('tr');
    if (!tr) return -1;
    const tds = Array.from(tr.querySelectorAll('td'));
    return tds.indexOf(td as HTMLTableCellElement);
};

// Get row element dari input
const getRowElement = (input: HTMLElement): HTMLTableRowElement | null => {
    return input.closest('tr');
};

// Cari input di baris lain dengan kolom yang sama atau terdekat
const findInputInRow = (row: HTMLTableRowElement, targetColIndex: number): HTMLElement | null => {
    const inputs = Array.from(row.querySelectorAll('input:not([type="file"]), textarea')) as HTMLElement[];
    if (inputs.length === 0) return null;
    
    // Cari input dengan kolom index yang sama
    for (const input of inputs) {
        const colIdx = getColumnIndex(input);
        if (colIdx === targetColIndex) return input;
    }
    
    // Jika tidak ada, cari input terdekat
    let closest: HTMLElement | null = null;
    let minDiff = Infinity;
    for (const input of inputs) {
        const colIdx = getColumnIndex(input);
        const diff = Math.abs(colIdx - targetColIndex);
        if (diff < minDiff) {
            minDiff = diff;
            closest = input;
        }
    }
    
    return closest;
};

// Cari baris berikutnya/sebelumnya yang punya input
const findAdjacentRow = (currentRow: HTMLTableRowElement, direction: 'next' | 'prev'): HTMLTableRowElement | null => {
    let row = direction === 'next' ? currentRow.nextElementSibling : currentRow.previousElementSibling;
    
    while (row) {
        // Skip baris yang bukan data row (kategori header, total row, tombol tambah baris)
        if (row.tagName === 'TR' && row.querySelector('input:not([type="file"]), textarea')) {
            return row as HTMLTableRowElement;
        }
        row = direction === 'next' ? row.nextElementSibling : row.previousElementSibling;
    }
    
    return null;
};

// Navigate dengan arrow keys
const handleArrowNavigation = (e: KeyboardEvent) => {
    const target = e.target as HTMLElement;
    if (!target || !['INPUT', 'TEXTAREA'].includes(target.tagName)) return;
    
    const inputType = (target as HTMLInputElement).type;
    const isTextarea = target.tagName === 'TEXTAREA';
    const isNumberInput = inputType === 'number';
    const isDateInput = inputType === 'date';
    
    // Untuk date input, biarkan default behavior
    if (isDateInput && !['Enter'].includes(e.key)) return;
    
    // Untuk number input, arrow up/down adalah untuk increment/decrement
    // Gunakan Ctrl+Arrow untuk navigasi
    if (isNumberInput && ['ArrowUp', 'ArrowDown'].includes(e.key) && !e.ctrlKey) {
        return; // Biarkan default behavior
    }
    
    // Untuk textarea, check apakah cursor di awal/akhir
    if (isTextarea) {
        const textarea = target as HTMLTextAreaElement;
        const atStart = textarea.selectionStart === 0;
        const atEnd = textarea.selectionStart === textarea.value.length;
        const lines = textarea.value.split('\n');
        const cursorPos = textarea.selectionStart || 0;
        const textBeforeCursor = textarea.value.substring(0, cursorPos);
        const currentLine = textBeforeCursor.split('\n').length;
        const isFirstLine = currentLine === 1;
        const isLastLine = currentLine === lines.length;
        
        // Arrow up/down di textarea: hanya navigate jika di baris pertama/terakhir
        if (e.key === 'ArrowUp' && !isFirstLine) return;
        if (e.key === 'ArrowDown' && !isLastLine) return;
        if (e.key === 'ArrowLeft' && !atStart) return;
        if (e.key === 'ArrowRight' && !atEnd) return;
    }
    
    const currentRow = getRowElement(target);
    if (!currentRow) return;
    
    const currentColIndex = getColumnIndex(target);
    const currentTd = target.closest('td');
    
    // Get all inputs in current row
    const inputsInRow = Array.from(currentRow.querySelectorAll('input:not([type="file"]), textarea')) as HTMLElement[];
    const currentInputIndex = inputsInRow.indexOf(target);
    
    let nextElement: HTMLElement | null = null;
    
    switch (e.key) {
        case 'ArrowRight':
            // Pindah ke input berikutnya di baris yang sama
            if (!isTextarea || (target as HTMLTextAreaElement).selectionStart === (target as HTMLTextAreaElement).value.length) {
                if (currentInputIndex < inputsInRow.length - 1) {
                    nextElement = inputsInRow[currentInputIndex + 1];
                }
            }
            break;
            
        case 'ArrowLeft':
            // Pindah ke input sebelumnya di baris yang sama
            if (!isTextarea || (target as HTMLTextAreaElement).selectionStart === 0) {
                if (currentInputIndex > 0) {
                    nextElement = inputsInRow[currentInputIndex - 1];
                }
            }
            break;
            
        case 'ArrowDown':
            // Pindah ke baris berikutnya
            const nextRow = findAdjacentRow(currentRow, 'next');
            if (nextRow) {
                nextElement = findInputInRow(nextRow, currentColIndex);
            }
            break;
            
        case 'ArrowUp':
            // Pindah ke baris sebelumnya
            const prevRow = findAdjacentRow(currentRow, 'prev');
            if (prevRow) {
                nextElement = findInputInRow(prevRow, currentColIndex);
            }
            break;
            
        case 'Enter':
            // Enter pindah ke input berikutnya (atau baris berikutnya jika di akhir)
            if (!e.shiftKey && !e.ctrlKey && !isTextarea) {
                // Coba input berikutnya di baris yang sama dulu
                if (currentInputIndex < inputsInRow.length - 1) {
                    nextElement = inputsInRow[currentInputIndex + 1];
                } else {
                    // Jika sudah di akhir baris, pindah ke baris berikutnya
                    const nextRowForEnter = findAdjacentRow(currentRow, 'next');
                    if (nextRowForEnter) {
                        const inputsInNextRow = Array.from(nextRowForEnter.querySelectorAll('input:not([type="file"]), textarea')) as HTMLElement[];
                        nextElement = inputsInNextRow[0] || null;
                    }
                }
            }
            break;
            
        case 'Tab':
            // Biarkan default Tab behavior
            return;
    }
    
    if (nextElement && nextElement !== target) {
        e.preventDefault();
        nextElement.focus();
        // Select all text di input baru
        if ('select' in nextElement) {
            nextTick(() => (nextElement as HTMLInputElement).select());
        }
    }
};

// Handle keyboard shortcuts
const handleKeyboardShortcuts = (e: KeyboardEvent) => {
    // Ctrl + B: Tambah Baris (tanggal sama) untuk kategori yang sedang difokuskan
    if (e.ctrlKey && e.key === 'b') {
        e.preventDefault();
        
        // Cari kategori yang sedang aktif berdasarkan fokus
        const activeElement = document.activeElement as HTMLElement;
        const row = activeElement?.closest('tr');
        const kategoriRow = row?.closest('tbody')?.querySelector('tr.bg-accent\\/50');
        
        if (activeKategoriId.value) {
            // Cari grup tanggal terakhir dari kategori aktif
            const grouped = getGroupedRowsByTanggal(activeKategoriId.value);
            if (grouped.length > 0) {
                const lastGroup = grouped[grouped.length - 1];
                addRowToTanggal(activeKategoriId.value, lastGroup.tanggal);
                toast({ title: 'Baris baru ditambahkan (Ctrl+B)', variant: 'success' });
            } else {
                addRowWithNewTanggal(activeKategoriId.value);
                toast({ title: 'Tanggal baru ditambahkan', variant: 'success' });
            }
        } else if (sortedKategoris.value.length > 0) {
            // Default ke kategori pertama jika tidak ada yang aktif
            const firstKategori = sortedKategoris.value[0];
            const grouped = getGroupedRowsByTanggal(firstKategori.id);
            if (grouped.length > 0) {
                const lastGroup = grouped[grouped.length - 1];
                addRowToTanggal(firstKategori.id, lastGroup.tanggal);
                toast({ title: 'Baris baru ditambahkan (Ctrl+B)', variant: 'success' });
            } else {
                addRowWithNewTanggal(firstKategori.id);
            }
        }
        return;
    }
    
    // Ctrl + D: Tambah Tanggal Baru untuk kategori yang sedang difokuskan
    if (e.ctrlKey && e.key === 'd') {
        e.preventDefault();
        
        if (activeKategoriId.value) {
            addRowWithNewTanggal(activeKategoriId.value);
            toast({ title: 'Tanggal baru ditambahkan (Ctrl+D)', variant: 'success' });
        } else if (sortedKategoris.value.length > 0) {
            // Default ke kategori pertama jika tidak ada yang aktif
            addRowWithNewTanggal(sortedKategoris.value[0].id);
            toast({ title: 'Tanggal baru ditambahkan (Ctrl+D)', variant: 'success' });
        }
        return;
    }
    
    // Ctrl + S: Simpan
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        saveAll();
        return;
    }
    
    // Ctrl + E: Export Excel
    if (e.ctrlKey && e.key === 'e') {
        e.preventDefault();
        exportToExcel();
        return;
    }
    
    // Ctrl + Delete: Hapus baris aktif
    if (e.ctrlKey && e.key === 'Delete') {
        e.preventDefault();
        
        const activeElement = document.activeElement as HTMLElement;
        const row = activeElement?.closest('tr[data-row-index]');
        if (row) {
            const rowIndex = parseInt(row.getAttribute('data-row-index') || '-1');
            if (rowIndex >= 0) {
                removeRow(rowIndex);
                toast({ title: 'Baris dihapus (Ctrl+Delete)', variant: 'success' });
            }
        }
        return;
    }
};

// Setup event listeners
onMounted(() => {
    document.addEventListener('keydown', handleKeyboardShortcuts);
    document.addEventListener('keydown', handleArrowNavigation);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeyboardShortcuts);
    document.removeEventListener('keydown', handleArrowNavigation);
});
</script>

<template>
    <Head :title="`Tabel ${template.title}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-foreground">{{ template.title }}</h1>
                    <p class="text-sm text-muted-foreground mt-2">Periode: {{ periode }}</p>
                    <p v-if="template.deskripsi" class="text-sm text-muted-foreground mt-1">{{ template.deskripsi }}</p>
                </div>
                <div class="flex gap-2">
                    <Button 
                        v-if="activeTab === 'uang-keluar' && canEditTabel && selectedRows.length > 0" 
                        @click="openBulkDeleteDialog" 
                        :disabled="deleting" 
                        variant="destructive"
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    >
                        <Trash2 class="h-4 w-4 mr-2" />
                        {{ deleting ? 'Menghapus...' : `Hapus (${selectedRows.length})` }}
                    </Button>
                    <Button v-if="activeTab === 'uang-keluar' && canEditTabel" @click="saveAll" :disabled="saving" class="bg-primary text-primary-foreground hover:bg-primary/90">
                        <Save class="h-4 w-4 mr-2" />
                        {{ saving ? 'Menyimpan...' : 'Simpan Semua' }}
                    </Button>
                    <Button v-if="canRekap" @click="router.visit(`/laporan-keuangan/templates/${template.id}/rekap`)" variant="outline" class="border-purple-600 text-purple-600 hover:bg-purple-50 hover:text-purple-700">
                        <FileText class="h-4 w-4 mr-2" />
                        Rekap
                    </Button>
                    <Button v-if="activeTab === 'uang-keluar'" @click="exportToExcel" :disabled="exporting" variant="outline" class="border-green-600 text-green-600 hover:bg-green-50 hover:text-green-700">
                        <Download class="h-4 w-4 mr-2" />
                        {{ exporting ? 'Exporting...' : 'Export Excel' }}
                    </Button>
                    <Button variant="secondary" @click="handleBack">
                        <ArrowLeft class="h-4 w-4 mr-2" />
                        Kembali
                    </Button>
                </div>
            </div>

            <!-- Tabs -->
            <TabsContainer :tabs="tabs" :default-tab="activeTab" @change="(tab: string) => activeTab = tab">
                <template #default="{ activeTab: currentTab }">
                    <!-- Tab Uang Keluar -->
                    <div v-show="currentTab === 'uang-keluar'" class="p-4 space-y-4">
                        <!-- Keyboard Shortcuts Info -->
                        <div class="flex flex-wrap gap-4 text-xs text-muted-foreground bg-muted/50 px-4 py-2 rounded-lg">
                            <span class="font-medium">Keyboard Shortcuts:</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">←→</kbd> Kolom</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">↑↓</kbd> Baris</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">Enter</kbd> Kolom/Baris berikutnya</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">Ctrl+B</kbd> Tambah Baris</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">Ctrl+D</kbd> Tambah Tanggal</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">Ctrl+S</kbd> Simpan</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">Ctrl+E</kbd> Export Excel</span>
                            <span><kbd class="px-1.5 py-0.5 bg-background border border-border rounded text-[10px]">Ctrl+Del</kbd> Hapus Baris</span>
                        </div>

                        <!-- Tabel Laporan Uang Keluar -->
                        <Card class="border-border shadow-sm">
                <CardHeader class="border-b border-border bg-card">
                    <CardTitle class="text-xl text-card-foreground">Tabel Laporan</CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto relative -mx-4 md:mx-0">
                        <div class="min-w-full inline-block">
                            <table ref="tableRef" class="w-full border-collapse min-w-full">
                            <!-- Header -->
                            <thead>
                                <tr class="bg-muted border-b border-border">
                                    <th v-if="canEditTabel" class="border-r border-border px-2 py-3 text-center text-sm font-semibold text-foreground sticky left-0 bg-muted z-50" style="position: sticky; left: 0; min-width: 48px; width: 48px;">
                                        <label class="relative inline-flex h-5 w-5 cursor-pointer items-center justify-center rounded-md border border-gray-500 dark:border-white/40">
                                            <input
                                                type="checkbox"
                                                class="peer sr-only"
                                                :checked="isAllSelected"
                                                :indeterminate="isIndeterminate"
                                                @change="toggleSelectAll"
                                            />
                                            <div class="bg-primary h-3 w-3 scale-0 transform rounded-sm transition-all peer-checked:scale-100"></div>
                                        </label>
                                    </th>
                                    <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground sticky z-50" :class="canEditTabel ? 'bg-muted' : 'bg-muted'" :style="canEditTabel ? 'position: sticky; left: 48px; min-width: 70px; width: 70px;' : 'position: sticky; left: 0; min-width: 70px; width: 70px;'">
                                        No
                                    </th>
                                    <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground min-w-[120px]">
                                        Tanggal
                                    </th>
                                    <th
                                        v-for="column in sortedColumns"
                                        :key="column.id"
                                        class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground min-w-[150px] whitespace-nowrap"
                                    >
                                        {{ column.label_column }}
                                        <span v-if="column.is_required" class="text-destructive ml-1">*</span>
                                    </th>
                                    <th v-if="canEditTabel" class="px-4 py-3 text-center text-sm font-semibold text-foreground sticky right-0 bg-muted z-50" style="position: sticky; right: 0; min-width: 80px; width: 80px;">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Group by Kategori -->
                                <template v-for="kategori in sortedKategoris" :key="kategori.id">
                                    <!-- Kategori Header -->
                                    <tr class="bg-accent/50 border-b-2 border-border">
                                        <td
                                            :colspan="canEditTabel ? sortedColumns.length + 4 : sortedColumns.length + 2"
                                            class="px-4 py-3 font-bold text-accent-foreground sticky left-0 bg-accent/50 z-50"
                                            style="position: sticky; left: 0;"
                                        >
                                            <div class="flex items-center justify-between">
                                                <span>{{ kategori.nama_kategori }}</span>
                                                <Button
                                                    v-if="canEditTabel"
                                                    variant="ghost"
                                                    size="sm"
                                                    @click="addRowWithNewTanggal(kategori.id)"
                                                    class="h-8"
                                                >
                                                    <Plus class="h-4 w-4 mr-1" />
                                                    Tambah Tanggal Baru
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Data rows untuk kategori ini -->
                                    <template v-if="getRowsForKategori(kategori.id).length > 0">
                                        <template v-for="(group, groupIndex) in getGroupedRowsByTanggal(kategori.id)" :key="`group-${kategori.id}-${groupIndex}`">
                                            <tr
                                                v-for="(row, rowIndexInGroup) in group.rows"
                                                :key="`${kategori.id}-${group.tanggal}-${rowIndexInGroup}`"
                                                :data-row-index="tableData.indexOf(row)"
                                                :data-kategori-id="kategori.id"
                                                :class="[
                                                    (groupIndex + rowIndexInGroup) % 2 === 0 ? 'bg-card border-b border-border hover:bg-muted/50 transition-colors' : 'bg-background border-b border-border hover:bg-muted/50 transition-colors',
                                                    isRowSelected(row.id) ? 'bg-primary/10 border-primary/20' : ''
                                                ]"
                                                @focusin="activeKategoriId = kategori.id"
                                            >
                                                <td v-if="canEditTabel" class="border-r border-border px-2 py-2 text-center sticky left-0 z-40" :style="'position: sticky; left: 0; min-width: 48px; width: 48px;'" :class="[
                                                    (groupIndex + rowIndexInGroup) % 2 === 0 ? 'bg-card' : 'bg-muted/30',
                                                    isRowSelected(row.id) ? 'bg-primary/10' : ''
                                                ]">
                                                    <label v-if="row.id" class="relative inline-flex h-5 w-5 cursor-pointer items-center justify-center rounded-md border border-gray-500 dark:border-white/40">
                                                        <input
                                                            type="checkbox"
                                                            class="peer sr-only"
                                                            :checked="isRowSelected(row.id)"
                                                            @change="() => toggleSelectRow(row.id)"
                                                        />
                                                        <svg
                                                            class="text-primary h-4 w-4 scale-75 opacity-0 transition-all duration-200 peer-checked:scale-100 peer-checked:opacity-100"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            stroke-width="3"
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    </label>
                                                </td>
                                                <td class="border-r border-border px-4 py-2 text-center text-sm text-foreground sticky z-40" :style="canEditTabel ? 'position: sticky; left: 48px; min-width: 70px; width: 70px;' : 'position: sticky; left: 0; min-width: 70px; width: 70px;'" :class="[
                                                    (groupIndex + rowIndexInGroup) % 2 === 0 ? 'bg-card' : 'bg-muted/30'
                                                ]">
                                                    {{ getRowsForKategori(kategori.id).indexOf(row) + 1 }}
                                                </td>
                                                <td 
                                                    v-if="rowIndexInGroup === 0" 
                                                    class="border-r border-border px-2 py-2"
                                                    :rowspan="group.rows.length"
                                                >
                                                    <Input
                                                        v-model="row.tanggal_transaksi"
                                                        type="date"
                                                        :required="true"
                                                        :min="formatDateForInput(props.template.tanggal_mulai)"
                                                        :max="formatDateForInput(props.template.tanggal_selesai)"
                                                        :disabled="!canEditTabel"
                                                        class="h-8 text-sm border-border focus:ring-ring w-full"
                                                        @change="() => {
                                                            // Update semua baris dalam grup dengan tanggal yang sama
                                                            const oldTanggal = group.tanggal;
                                                            const newTanggal = row.tanggal_transaksi;
                                                            if (oldTanggal !== newTanggal) {
                                                                // Cari semua baris dalam kategori yang sama dengan tanggal lama
                                                                const rowsInKategori = getRowsForKategori(kategori.id);
                                                                rowsInKategori.forEach((r: TableRow) => {
                                                                    if (r !== row && r.tanggal_transaksi === oldTanggal) {
                                                                        r.tanggal_transaksi = newTanggal;
                                                                    }
                                                                });
                                                            }
                                                        }"
                                                        @blur="() => { 
                                                            if (!row.tanggal_transaksi) { 
                                                                row.tanggal_transaksi = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0]; 
                                                            } else if (!validateTanggal(row.tanggal_transaksi)) {
                                                                toast({ 
                                                                    title: 'Tanggal harus dalam periode laporan', 
                                                                    variant: 'destructive' 
                                                                });
                                                                row.tanggal_transaksi = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0];
                                                            }
                                                        }"
                                                    />
                                                </td>
                                            <td
                                                v-for="column in sortedColumns"
                                                :key="column.id"
                                                class="border-r border-border px-2 py-2"
                                            >
                                                <!-- Image/File Upload -->
                                                <div v-if="column.tipe_column === 'image' || column.tipe_column === 'file'" class="space-y-2">
                                                    <Input
                                                        v-if="canEditTabel"
                                                        :type="'file'"
                                                        :accept="column.tipe_column === 'image' ? 'image/*' : undefined"
                                                        @change="(e: Event) => handleFileUpload(e, row, column)"
                                                        class="h-8 text-sm border-border focus:ring-ring w-full"
                                                    />
                                                    <div v-if="row.data_json[column.nama_column]" class="mt-1">
                                                        <img
                                                            v-if="column.tipe_column === 'image' && isImageUrl(row.data_json[column.nama_column])"
                                                            :src="row.data_json[column.nama_column]"
                                                            alt="Preview"
                                                            class="max-w-[100px] max-h-[100px] object-cover rounded border border-border cursor-pointer hover:opacity-80 transition-opacity"
                                                            @click="openImageModal(row.data_json[column.nama_column])"
                                                        />
                                                        <a
                                                            v-else
                                                            :href="row.data_json[column.nama_column]"
                                                            target="_blank"
                                                            class="text-sm text-blue-600 hover:underline"
                                                        >
                                                            {{ column.tipe_column === 'image' ? 'Lihat Gambar' : 'Lihat File' }}
                                                        </a>
                                                    </div>
                                                </div>
                                                <!-- Textarea -->
                                                <textarea
                                                    v-else-if="column.tipe_column === 'textarea'"
                                                    v-model="row.data_json[column.nama_column]"
                                                    :required="column.is_required"
                                                    :disabled="!canEditTabel"
                                                    class="w-full h-16 px-3 py-2 text-sm border border-border rounded-md bg-background text-foreground focus:ring-2 focus:ring-ring focus:outline-none resize-none"
                                                    :placeholder="`Masukkan ${column.label_column}`"
                                                />
                                                <!-- Number/Decimal dengan Currency Format -->
                                                <div v-else-if="column.format_number === 'currency' && ['number', 'decimal'].includes(column.tipe_column)" class="space-y-1">
                                                    <div class="relative">
                                                        <span class="absolute left-2 top-1/2 -translate-y-1/2 text-sm text-muted-foreground font-medium">Rp</span>
                                                        <Input
                                                            v-model.number="row.data_json[column.nama_column]"
                                                            type="number"
                                                            :required="column.is_required"
                                                            :step="column.tipe_column === 'decimal' ? '0.01' : undefined"
                                                            :disabled="!canEditTabel"
                                                            class="h-8 text-sm border-border focus:ring-ring w-full pl-8"
                                                            :placeholder="`Masukkan ${column.label_column}`"
                                                            @blur="() => formatCurrencyInput(row, column)"
                                                        />
                                                    </div>
                                                    <div v-if="row.data_json[column.nama_column] && !isNaN(row.data_json[column.nama_column])" class="text-xs text-muted-foreground">
                                                        {{ formatCurrencyDisplay(row.data_json[column.nama_column]) }}
                                                    </div>
                                                </div>
                                                <!-- Number/Decimal biasa -->
                                                <Input
                                                    v-else-if="['number', 'decimal'].includes(column.tipe_column)"
                                                    v-model="row.data_json[column.nama_column]"
                                                    type="number"
                                                    :required="column.is_required"
                                                    :step="column.tipe_column === 'decimal' ? '0.01' : undefined"
                                                    :disabled="!canEditTabel"
                                                    class="h-8 text-sm border-border focus:ring-ring w-full"
                                                    :placeholder="`Masukkan ${column.label_column}`"
                                                />
                                                <!-- Date -->
                                                <Input
                                                    v-else-if="column.tipe_column === 'date'"
                                                    v-model="row.data_json[column.nama_column]"
                                                    type="date"
                                                    :required="column.is_required"
                                                    :disabled="!canEditTabel"
                                                    class="h-8 text-sm border-border focus:ring-ring w-full"
                                                />
                                                <!-- Text -->
                                                <Input
                                                    v-else
                                                    v-model="row.data_json[column.nama_column]"
                                                    type="text"
                                                    :required="column.is_required"
                                                    :disabled="!canEditTabel"
                                                    class="h-8 text-sm border-border focus:ring-ring w-full"
                                                    :placeholder="`Masukkan ${column.label_column}`"
                                                />
                                            </td>
                                            <td v-if="canEditTabel" class="px-2 py-2 text-center sticky right-0 z-40" style="position: sticky; right: 0; min-width: 80px; width: 80px;" :class="(groupIndex + rowIndexInGroup) % 2 === 0 ? 'bg-card' : 'bg-muted/30'">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    @click="removeRow(tableData.indexOf(row))"
                                                    class="h-8 w-8 p-0 text-destructive hover:text-destructive hover:bg-destructive/10"
                                                >
                                                    <Trash2 class="h-4 w-4" />
                                                </Button>
                                            </td>
                                        </tr>
                                            <!-- Tombol tambah baris di bawah setiap grup tanggal -->
                                            <tr v-if="canEditTabel" class="bg-muted/30 border-b border-border">
                                                <td :colspan="sortedColumns.length + 4" class="px-4 py-2 bg-muted/30">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        @click="addRowToTanggal(kategori.id, group.tanggal)"
                                                        class="h-7 text-xs text-muted-foreground hover:text-foreground"
                                                    >
                                                        <Plus class="h-3 w-3 mr-1" />
                                                        Tambah Baris ({{ formatTanggalDisplay(group.tanggal) }})
                                                    </Button>
                                                </td>
                                            </tr>
                                        </template>
                                    </template>
                                    
                                    <!-- Empty state untuk kategori -->
                                    <tr v-else class="border-b border-border">
                                        <td
                                            :colspan="canEditTabel ? sortedColumns.length + 4 : sortedColumns.length + 2"
                                            class="px-4 py-8 text-center text-sm text-muted-foreground"
                                        >
                                            {{ canEditTabel ? 'Belum ada data. Klik "Tambah Tanggal Baru" untuk menambahkan data.' : 'Belum ada data.' }}
                                        </td>
                                    </tr>
                                    
                                    <!-- Total per kategori -->
                                    <tr v-if="getRowsForKategori(kategori.id).length > 0" class="bg-muted/50 border-t-2 border-border font-semibold">
                                        <td class="border-r border-border px-4 py-3 text-right sticky left-0 bg-muted/50 z-50" :style="'position: sticky; left: 0;'" :colspan="canEditTabel ? sortedColumns.length + 3 : sortedColumns.length + 1">
                                            Total {{ kategori.nama_kategori }}:
                                        </td>
                                        <td class="border-r border-border px-4 py-3 text-right font-bold text-foreground whitespace-nowrap">
                                            {{ formatCurrencyDisplay(getTotalPerKategori(kategori.id)) }}
                                        </td>
                                        <td v-if="canEditTabel" class="px-4 py-3 sticky right-0 bg-muted/50 z-50" style="position: sticky; right: 0; min-width: 80px; width: 80px;"></td>
                                    </tr>
                                </template>
                                
                                <!-- Total semua kategori -->
                                <tr v-if="sortedKategoris.length > 0 && getTotalSemuaKategori > 0" class="bg-primary/10 border-t-4 border-primary font-bold">
                                    <td class="border-r border-border px-4 py-4 text-right sticky left-0 bg-primary/10 z-50" :style="'position: sticky; left: 0;'" :colspan="canEditTabel ? sortedColumns.length + 3 : sortedColumns.length + 1">
                                        TOTAL SEMUA KATEGORI:
                                    </td>
                                    <td class="border-r border-border px-4 py-4 text-right font-bold text-primary text-lg whitespace-nowrap">
                                        {{ formatCurrencyDisplay(getTotalSemuaKategori) }}
                                    </td>
                                    <td v-if="canEditTabel" class="px-4 py-4 sticky right-0 bg-primary/10 z-50" style="position: sticky; right: 0; min-width: 80px; width: 80px;"></td>
                                </tr>

                                <!-- Jika tidak ada kategori -->
                                <tr v-if="!sortedKategoris.length">
                                    <td
                                        :colspan="canEditTabel ? sortedColumns.length + 4 : sortedColumns.length + 2"
                                        class="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        Template belum memiliki kategori. Silakan edit template terlebih dahulu.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </CardContent>
            </Card>
                    </div>

                    <!-- Tab Uang Masuk -->
                    <div v-show="currentTab === 'uang-masuk'" class="p-4">
                        <UangMasuk 
                            ref="uangMasukRef"
                            :template="template" 
                            :uang-masuk-data="uangMasukData"
                            :can-edit="canEditTabel"
                        />
                    </div>

                    <!-- Tab Sisa Saldo -->
                    <div v-show="currentTab === 'sisa-saldo'" class="p-6">
                        <Card class="border-border shadow-sm max-w-2xl mx-auto">
                            <CardHeader class="border-b border-border bg-card">
                                <CardTitle class="text-xl text-card-foreground text-center">Ringkasan Saldo</CardTitle>
                            </CardHeader>
                            <CardContent class="p-6 space-y-6">
                                <!-- Total Uang Masuk -->
                                <div class="flex justify-between items-center p-4 bg-green-50 dark:bg-green-950/30 rounded-lg border border-green-200 dark:border-green-800">
                                    <div class="flex items-center gap-3">
                                        <TrendingUp class="h-6 w-6 text-green-600" />
                                        <span class="text-lg font-medium text-green-700 dark:text-green-400">Total Uang Masuk</span>
                                    </div>
                                    <span class="text-xl font-bold text-green-600">{{ formatCurrencyDisplay(getTotalUangMasuk) }}</span>
                                </div>

                                <!-- Total Uang Keluar -->
                                <div class="flex justify-between items-center p-4 bg-red-50 dark:bg-red-950/30 rounded-lg border border-red-200 dark:border-red-800">
                                    <div class="flex items-center gap-3">
                                        <TrendingDown class="h-6 w-6 text-red-600" />
                                        <span class="text-lg font-medium text-red-700 dark:text-red-400">Total Uang Keluar</span>
                                    </div>
                                    <span class="text-xl font-bold text-red-600">{{ formatCurrencyDisplay(getTotalSemuaKategori) }}</span>
                                </div>

                                <!-- Divider -->
                                <div class="border-t-2 border-dashed border-border"></div>

                                <!-- Sisa Saldo -->
                                <div class="flex justify-between items-center p-5 rounded-lg border-2" :class="getSisaSaldo >= 0 ? 'bg-blue-50 dark:bg-blue-950/30 border-blue-300 dark:border-blue-700' : 'bg-orange-50 dark:bg-orange-950/30 border-orange-300 dark:border-orange-700'">
                                    <div class="flex items-center gap-3">
                                        <Wallet class="h-7 w-7" :class="getSisaSaldo >= 0 ? 'text-blue-600' : 'text-orange-600'" />
                                        <span class="text-xl font-bold" :class="getSisaSaldo >= 0 ? 'text-blue-700 dark:text-blue-400' : 'text-orange-700 dark:text-orange-400'">SISA SALDO</span>
                                    </div>
                                    <span class="text-2xl font-bold" :class="getSisaSaldo >= 0 ? 'text-blue-600' : 'text-orange-600'">
                                        {{ formatCurrencyDisplay(getSisaSaldo) }}
                                    </span>
                                </div>

                                <!-- Status Message -->
                                <div v-if="getSisaSaldo < 0" class="text-center p-3 bg-orange-100 dark:bg-orange-950/50 rounded-lg">
                                    <p class="text-sm text-orange-700 dark:text-orange-400">
                                        ⚠️ Pengeluaran melebihi pemasukan sebesar <strong>{{ formatCurrencyDisplay(Math.abs(getSisaSaldo)) }}</strong>
                                    </p>
                                </div>
                                <div v-else-if="getSisaSaldo > 0" class="text-center p-3 bg-green-100 dark:bg-green-950/50 rounded-lg">
                                    <p class="text-sm text-green-700 dark:text-green-400">
                                        ✅ Saldo positif! Anda memiliki surplus sebesar <strong>{{ formatCurrencyDisplay(getSisaSaldo) }}</strong>
                                    </p>
                                </div>
                                <div v-else class="text-center p-3 bg-gray-100 dark:bg-gray-800 rounded-lg">
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        ⚖️ Pemasukan dan pengeluaran seimbang
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </template>
            </TabsContainer>
        </div>
        
        <!-- Image Preview Modal -->
        <Dialog v-model:open="showImageModal">
            <DialogContent class="max-w-4xl max-h-[90vh]">
                <DialogHeader>
                    <DialogTitle>Preview Gambar</DialogTitle>
                </DialogHeader>
                <div class="flex justify-center items-center p-4">
                    <img
                        v-if="selectedImageUrl"
                        :src="selectedImageUrl"
                        alt="Preview"
                        class="max-w-full max-h-[70vh] object-contain rounded"
                    />
                </div>
            </DialogContent>
        </Dialog>

        <!-- Bulk Delete Confirmation Dialog -->
        <Dialog v-model:open="showBulkDeleteDialog">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus data terpilih?</DialogTitle>
                    <DialogDescription>
                        Anda akan menghapus <strong>{{ selectedRows.length }}</strong> data yang dipilih. Tindakan ini tidak dapat dibatalkan.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="showBulkDeleteDialog = false" :disabled="deleting">
                        Batal
                    </Button>
                    <Button variant="destructive" @click="bulkDeleteRows" :disabled="deleting">
                        {{ deleting ? 'Menghapus...' : 'Ya, Hapus' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Reject Dialog -->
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
    </AppLayout>
</template>

<style scoped>
table {
    font-size: 14px;
}

th,
td {
    white-space: nowrap;
}

/* Sticky header */
thead th {
    position: sticky;
    top: 0;
    z-index: 20;
}

/* Sticky first column */
th:first-child,
td:first-child {
    position: sticky;
    left: 0;
    z-index: 10;
}

/* Ensure proper background for sticky elements */
th:first-child {
    background-color: hsl(var(--muted));
}

td:first-child {
    background-color: hsl(var(--background));
}
</style>
