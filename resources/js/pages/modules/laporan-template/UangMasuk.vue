<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Plus, Trash2, Download } from 'lucide-vue-next';
import { computed, ref, onMounted, onUnmounted, nextTick } from 'vue';
import { useToast } from '@/components/ui/toast/useToast';
import { router } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';

const { toast } = useToast();

const props = defineProps<{
    template: {
        id: number;
        title: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    };
    uangMasukData?: Array<{
        id: number;
        tanggal_transaksi: string;
        keterangan: string;
        jumlah: number;
        foto?: string;
    }>;
    canEdit?: boolean;
}>();

// Determine if user can edit
const canEditUangMasuk = computed(() => props.canEdit !== false);

// Data structure
interface UangMasukRow {
    id?: number;
    tanggal_transaksi: string;
    keterangan: string;
    jumlah: number | string;
    foto?: string;
    isNew?: boolean;
}

// Format tanggal untuk input (YYYY-MM-DD)
const formatDateForInput = (dateString: string | null | undefined): string => {
    if (!dateString) return '';
    try {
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

// Initialize table data
const tableData = ref<UangMasukRow[]>([]);

// Initialize dengan data yang sudah ada
if (props.uangMasukData && props.uangMasukData.length > 0) {
    tableData.value = props.uangMasukData.map((data) => ({
        id: data.id,
        tanggal_transaksi: formatDateForInput(data.tanggal_transaksi) || new Date().toISOString().split('T')[0],
        keterangan: data.keterangan || '',
        jumlah: data.jumlah || 0,
        foto: data.foto || '',
        isNew: false,
    }));
}

// Group rows by tanggal
const getGroupedRowsByTanggal = () => {
    const grouped: Array<{ tanggal: string; rows: UangMasukRow[] }> = [];
    
    tableData.value.forEach((row) => {
        const tanggal = row.tanggal_transaksi || '';
        const existingGroup = grouped.find((g) => g.tanggal === tanggal);
        
        if (existingGroup) {
            existingGroup.rows.push(row);
        } else {
            grouped.push({ tanggal, rows: [row] });
        }
    });
    
    // Sort by tanggal
    grouped.sort((a, b) => {
        if (!a.tanggal) return 1;
        if (!b.tanggal) return -1;
        return a.tanggal.localeCompare(b.tanggal);
    });
    
    return grouped;
};

// Add row to specific tanggal
const addRowToTanggal = (tanggal: string) => {
    let insertIndex = -1;
    for (let i = tableData.value.length - 1; i >= 0; i--) {
        if (tableData.value[i].tanggal_transaksi === tanggal) {
            insertIndex = i;
            break;
        }
    }
    
    const newRow: UangMasukRow = {
        tanggal_transaksi: tanggal,
        keterangan: '',
        jumlah: 0,
        foto: '',
        isNew: true,
    };
    
    if (insertIndex >= 0) {
        tableData.value.splice(insertIndex + 1, 0, newRow);
    } else {
        tableData.value.push(newRow);
    }
};

// Add row with new tanggal
const addRowWithNewTanggal = () => {
    const existingTanggals = new Set(tableData.value.map(r => r.tanggal_transaksi));
    let tanggalToUse = '';
    
    if (tableData.value.length > 0) {
        const sortedTanggals = Array.from(existingTanggals).sort();
        const lastTanggal = sortedTanggals[sortedTanggals.length - 1];
        
        if (lastTanggal) {
            const lastDate = new Date(lastTanggal);
            lastDate.setDate(lastDate.getDate() + 1);
            tanggalToUse = lastDate.toISOString().split('T')[0];
            
            const tanggalSelesai = formatDateForInput(props.template.tanggal_selesai);
            if (tanggalSelesai && tanggalToUse > tanggalSelesai) {
                const tanggalMulai = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0];
                let currentDate = new Date(tanggalMulai);
                const endDate = new Date(tanggalSelesai);
                
                tanggalToUse = '';
                while (currentDate <= endDate) {
                    const dateStr = currentDate.toISOString().split('T')[0];
                    if (!existingTanggals.has(dateStr)) {
                        tanggalToUse = dateStr;
                        break;
                    }
                    currentDate.setDate(currentDate.getDate() + 1);
                }
                
                if (!tanggalToUse) {
                    const lastDate = new Date(sortedTanggals[sortedTanggals.length - 1]);
                    lastDate.setDate(lastDate.getDate() + 1);
                    tanggalToUse = lastDate.toISOString().split('T')[0];
                }
            }
        }
    }
    
    if (!tanggalToUse) {
        tanggalToUse = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0];
    }
    
    const newRow: UangMasukRow = {
        tanggal_transaksi: tanggalToUse,
        keterangan: '',
        jumlah: 0,
        foto: '',
        isNew: true,
    };
    
    let lastIndex = tableData.value.length - 1;
    if (lastIndex >= 0) {
        tableData.value.splice(lastIndex + 1, 0, newRow);
    } else {
        tableData.value.push(newRow);
    }
};

// Remove row
const removeRow = (index: number) => {
    const row = tableData.value[index];
    if (row.id) {
        router.delete(`/laporan-keuangan/templates/${props.template.id}/uang-masuk/${row.id}`, {
            onSuccess: () => {
                tableData.value.splice(index, 1);
                toast({ title: 'Data berhasil dihapus', variant: 'success' });
            },
            onError: () => {
                toast({ title: 'Gagal menghapus data', variant: 'destructive' });
            },
        });
    } else {
        tableData.value.splice(index, 1);
    }
};

// Calculate total
const totalJumlah = computed(() => {
    return tableData.value.reduce((sum, row) => {
        const value = typeof row.jumlah === 'string' ? parseFloat(row.jumlah) : row.jumlah;
        return sum + (isNaN(value) ? 0 : value);
    }, 0);
});

// Format currency
const formatCurrency = (value: number | string) => {
    const numValue = typeof value === 'string' ? parseFloat(value) : value;
    if (isNaN(numValue)) return '';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(numValue);
};

// Validasi tanggal
const validateTanggal = (tanggal: string) => {
    if (!tanggal) return true;
    if (!props.template.tanggal_mulai || !props.template.tanggal_selesai) return true;
    
    const tanggalInput = new Date(tanggal);
    const tanggalMulai = new Date(props.template.tanggal_mulai);
    const tanggalSelesai = new Date(props.template.tanggal_selesai);
    
    return tanggalInput >= tanggalMulai && tanggalInput <= tanggalSelesai;
};

// Handle file upload
const handleFileUpload = async (event: Event, row: UangMasukRow) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            row.foto = e.target?.result as string;
        };
        reader.readAsDataURL(file);
    }
};

// Check if value is image URL
const isImageUrl = (value: string) => {
    if (!value) return false;
    return value.startsWith('data:image/') || value.startsWith('http://') || value.startsWith('https://') || value.startsWith('/storage/');
};

// Image preview modal
const showImageModal = ref(false);
const selectedImageUrl = ref('');

const openImageModal = (imageUrl: string) => {
    selectedImageUrl.value = imageUrl;
    showImageModal.value = true;
};

// Save data
const saving = ref(false);

const saveData = async () => {
    saving.value = true;
    
    const dataToSave = tableData.value.map((row) => {
        let tanggalTransaksi = row.tanggal_transaksi;
        if (!tanggalTransaksi || tanggalTransaksi === '') {
            tanggalTransaksi = new Date().toISOString().split('T')[0];
        }
        
        return {
            id: row.id || null,
            laporan_template_id: props.template.id,
            tanggal_transaksi: tanggalTransaksi,
            keterangan: row.keterangan || '',
            jumlah: typeof row.jumlah === 'string' ? parseFloat(row.jumlah) || 0 : row.jumlah,
            foto: row.foto || null,
        };
    });
    
    router.post(`/laporan-keuangan/templates/${props.template.id}/uang-masuk/save`, {
        data: dataToSave,
    }, {
        onSuccess: () => {
            toast({ title: 'Data uang masuk berhasil disimpan', variant: 'success' });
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

// Export to Excel
const exporting = ref(false);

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

const exportToExcel = async () => {
    exporting.value = true;
    
    try {
        const XLSX = await loadXLSX();
        
        const data: any[][] = [];
        
        // Header
        data.push(['Tanggal', 'Keterangan', 'Jumlah']);
        
        // Data rows
        const grouped = getGroupedRowsByTanggal();
        grouped.forEach((group) => {
            group.rows.forEach((row, idx) => {
                data.push([
                    idx === 0 ? formatTanggalDisplay(group.tanggal) : '',
                    row.keterangan || '',
                    typeof row.jumlah === 'string' ? parseFloat(row.jumlah) || 0 : row.jumlah,
                ]);
            });
        });
        
        // Total
        data.push([]);
        data.push(['TOTAL', '', totalJumlah.value]);
        
        const ws = XLSX.utils.aoa_to_sheet(data);
        ws['!cols'] = [{ wch: 15 }, { wch: 30 }, { wch: 18 }];
        
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Uang Masuk');
        
        const filename = `Uang_Masuk_${props.template.title.replace(/[^a-zA-Z0-9]/g, '_')}_${new Date().toISOString().split('T')[0]}.xlsx`;
        XLSX.writeFile(wb, filename);
        
        toast({ title: 'Export berhasil!', variant: 'success' });
    } catch (error) {
        console.error('Export error:', error);
        toast({ title: 'Gagal export ke Excel', variant: 'destructive' });
    } finally {
        exporting.value = false;
    }
};

// Keyboard navigation
const tableRef = ref<HTMLElement | null>(null);

const findAdjacentRow = (currentRow: HTMLTableRowElement, direction: 'next' | 'prev'): HTMLTableRowElement | null => {
    let row = direction === 'next' ? currentRow.nextElementSibling : currentRow.previousElementSibling;
    
    while (row) {
        if (row.tagName === 'TR' && row.querySelector('input:not([type="file"]), textarea')) {
            return row as HTMLTableRowElement;
        }
        row = direction === 'next' ? row.nextElementSibling : row.previousElementSibling;
    }
    
    return null;
};

const handleKeydown = (e: KeyboardEvent) => {
    const target = e.target as HTMLElement;
    if (!target || !['INPUT', 'TEXTAREA'].includes(target.tagName)) return;
    
    const inputType = (target as HTMLInputElement).type;
    if (inputType === 'date' && !['Enter'].includes(e.key)) return;
    if (inputType === 'number' && ['ArrowUp', 'ArrowDown'].includes(e.key) && !e.ctrlKey) return;
    
    const currentRow = target.closest('tr');
    if (!currentRow) return;
    
    const inputsInRow = Array.from(currentRow.querySelectorAll('input:not([type="file"])')) as HTMLElement[];
    const currentInputIndex = inputsInRow.indexOf(target);
    
    let nextElement: HTMLElement | null = null;
    
    if (e.key === 'ArrowRight' || (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey)) {
        if (currentInputIndex < inputsInRow.length - 1) {
            nextElement = inputsInRow[currentInputIndex + 1];
        } else if (e.key === 'Enter') {
            const nextRow = findAdjacentRow(currentRow as HTMLTableRowElement, 'next');
            if (nextRow) {
                const inputs = Array.from(nextRow.querySelectorAll('input:not([type="file"])')) as HTMLElement[];
                nextElement = inputs[0] || null;
            }
        }
    } else if (e.key === 'ArrowLeft') {
        if (currentInputIndex > 0) {
            nextElement = inputsInRow[currentInputIndex - 1];
        }
    } else if (e.key === 'ArrowDown') {
        const nextRow = findAdjacentRow(currentRow as HTMLTableRowElement, 'next');
        if (nextRow) {
            const inputs = Array.from(nextRow.querySelectorAll('input:not([type="file"])')) as HTMLElement[];
            nextElement = inputs[Math.min(currentInputIndex, inputs.length - 1)] || null;
        }
    } else if (e.key === 'ArrowUp') {
        const prevRow = findAdjacentRow(currentRow as HTMLTableRowElement, 'prev');
        if (prevRow) {
            const inputs = Array.from(prevRow.querySelectorAll('input:not([type="file"])')) as HTMLElement[];
            nextElement = inputs[Math.min(currentInputIndex, inputs.length - 1)] || null;
        }
    }
    
    if (nextElement && nextElement !== target) {
        e.preventDefault();
        nextElement.focus();
        if ('select' in nextElement) {
            nextTick(() => (nextElement as HTMLInputElement).select());
        }
    }
};

// Expose save function for parent
defineExpose({ saveData, exportToExcel });
</script>

<template>
    <div class="space-y-4">
        <!-- Actions -->
        <div class="flex justify-between items-center">
            <Button v-if="canEditUangMasuk" @click="addRowWithNewTanggal" variant="outline" size="sm">
                <Plus class="h-4 w-4 mr-1" />
                Tambah Tanggal Baru
            </Button>
            <div v-else></div>
            <div class="flex gap-2">
                <Button v-if="canEditUangMasuk" @click="saveData" :disabled="saving" size="sm" class="bg-primary text-primary-foreground">
                    {{ saving ? 'Menyimpan...' : 'Simpan' }}
                </Button>
                <Button @click="exportToExcel" :disabled="exporting" variant="outline" size="sm" class="border-green-600 text-green-600 hover:bg-green-50">
                    <Download class="h-4 w-4 mr-1" />
                    {{ exporting ? 'Exporting...' : 'Export' }}
                </Button>
            </div>
        </div>

        <!-- Table -->
        <Card class="border-border shadow-sm">
            <CardHeader class="border-b border-border bg-card py-3">
                <CardTitle class="text-lg text-card-foreground">Data Uang Masuk</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table ref="tableRef" class="w-full border-collapse" @keydown="handleKeydown">
                        <thead>
                            <tr class="bg-muted border-b border-border">
                                <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground w-[60px]">No</th>
                                <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground w-[140px]">Tanggal</th>
                                <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground">Keterangan</th>
                                <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground w-[180px]">Jumlah</th>
                                <th class="border-r border-border px-4 py-3 text-left text-sm font-semibold text-foreground w-[150px]">Foto</th>
                                <th v-if="canEditUangMasuk" class="px-4 py-3 text-center text-sm font-semibold text-foreground w-[60px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-if="tableData.length > 0">
                                <template v-for="(group, groupIndex) in getGroupedRowsByTanggal()" :key="`group-${groupIndex}`">
                                    <tr
                                        v-for="(row, rowIndexInGroup) in group.rows"
                                        :key="`row-${groupIndex}-${rowIndexInGroup}`"
                                        :data-row-index="tableData.indexOf(row)"
                                        class="border-b border-border hover:bg-muted/50 transition-colors"
                                        :class="(groupIndex + rowIndexInGroup) % 2 === 0 ? 'bg-card' : 'bg-background'"
                                    >
                                        <td class="border-r border-border px-4 py-2 text-center text-sm">
                                            {{ tableData.indexOf(row) + 1 }}
                                        </td>
                                        <td 
                                            v-if="rowIndexInGroup === 0" 
                                            class="border-r border-border px-2 py-2"
                                            :rowspan="group.rows.length"
                                        >
                                            <Input
                                                v-model="row.tanggal_transaksi"
                                                type="date"
                                                :min="formatDateForInput(props.template.tanggal_mulai)"
                                                :max="formatDateForInput(props.template.tanggal_selesai)"
                                                :disabled="!canEditUangMasuk"
                                                class="h-8 text-sm w-full"
                                                @change="() => {
                                                    const oldTanggal = group.tanggal;
                                                    const newTanggal = row.tanggal_transaksi;
                                                    if (oldTanggal !== newTanggal) {
                                                        tableData.forEach((r: UangMasukRow) => {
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
                                                        toast({ title: 'Tanggal harus dalam periode laporan', variant: 'destructive' });
                                                        row.tanggal_transaksi = formatDateForInput(props.template.tanggal_mulai) || new Date().toISOString().split('T')[0];
                                                    }
                                                }"
                                            />
                                        </td>
                                        <td class="border-r border-border px-2 py-2">
                                            <Input
                                                v-model="row.keterangan"
                                                type="text"
                                                placeholder="Masukkan keterangan"
                                                :disabled="!canEditUangMasuk"
                                                class="h-8 text-sm w-full"
                                            />
                                        </td>
                                        <td class="border-r border-border px-2 py-2">
                                            <div class="space-y-1">
                                                <div class="relative">
                                                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-sm text-muted-foreground font-medium">Rp</span>
                                                    <Input
                                                        v-model.number="row.jumlah"
                                                        type="number"
                                                        placeholder="0"
                                                        :disabled="!canEditUangMasuk"
                                                        class="h-8 text-sm w-full pl-8"
                                                    />
                                                </div>
                                                <div v-if="row.jumlah && !isNaN(Number(row.jumlah))" class="text-xs text-muted-foreground">
                                                    {{ formatCurrency(row.jumlah) }}
                                                </div>
                                            </div>
                                        </td>
                                        <td class="border-r border-border px-2 py-2">
                                            <div class="space-y-1">
                                                <Input
                                                    v-if="canEditUangMasuk"
                                                    type="file"
                                                    accept="image/*"
                                                    @change="(e: Event) => handleFileUpload(e, row)"
                                                    class="h-8 text-xs w-full"
                                                />
                                                <img
                                                    v-if="row.foto && isImageUrl(row.foto)"
                                                    :src="row.foto"
                                                    alt="Preview"
                                                    class="max-w-[60px] max-h-[60px] object-cover rounded border cursor-pointer hover:opacity-80"
                                                    @click="openImageModal(row.foto)"
                                                />
                                            </div>
                                        </td>
                                        <td v-if="canEditUangMasuk" class="px-2 py-2 text-center">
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
                                    <!-- Tambah baris per tanggal -->
                                    <tr v-if="canEditUangMasuk" class="bg-muted/30 border-b border-border">
                                        <td :colspan="6" class="px-4 py-2 bg-muted/30">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                @click="addRowToTanggal(group.tanggal)"
                                                class="h-7 text-xs text-muted-foreground hover:text-foreground"
                                            >
                                                <Plus class="h-3 w-3 mr-1" />
                                                Tambah Baris ({{ formatTanggalDisplay(group.tanggal) }})
                                            </Button>
                                        </td>
                                    </tr>
                                </template>
                            </template>
                            
                            <!-- Empty state -->
                            <tr v-else class="border-b border-border">
                                <td :colspan="canEditUangMasuk ? 6 : 5" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                    {{ canEditUangMasuk ? 'Belum ada data. Klik "Tambah Tanggal Baru" untuk menambahkan data.' : 'Belum ada data.' }}
                                </td>
                            </tr>
                            
                            <!-- Total row -->
                            <tr v-if="tableData.length > 0" class="bg-primary/10 border-t-2 border-primary font-bold">
                                <td colspan="3" class="px-4 py-3 text-right font-bold">TOTAL:</td>
                                <td class="px-4 py-3 text-left font-bold text-primary">{{ formatCurrency(totalJumlah) }}</td>
                                <td :colspan="canEditUangMasuk ? 2 : 1"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
        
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
    </div>
</template>

