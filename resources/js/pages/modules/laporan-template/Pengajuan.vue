<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, Send, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useToast } from '@/components/ui/toast/useToast';
import { usePermission } from '@/composables/usePermission';

const { toast } = useToast();
const { canInputUang } = usePermission();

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
            format_number?: string;
            urutan: number;
            is_required?: boolean;
            is_visible?: boolean;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' },
    { title: 'Buat Pengajuan', href: `/laporan-keuangan/templates/${props.template.id}/pengajuan` },
];

// Sort kategoris dan columns by urutan
const sortedKategoris = computed(() => {
    if (!props.template.kategoris) return [];
    return [...props.template.kategoris].sort((a, b) => a.urutan - b.urutan);
});

const sortedColumns = computed(() => {
    if (!props.template.columns) return [];
    return [...props.template.columns]
        .filter((col) => col.is_visible)
        .sort((a, b) => a.urutan - b.urutan);
});

// Form data
interface PengajuanData {
    laporan_kategori_id: number | null;
    tanggal_transaksi: string;
    data_json: Record<string, any>;
}

const pengajuanData = ref<PengajuanData[]>([]);

// Add new row
const addRow = () => {
    const newRow: PengajuanData = {
        laporan_kategori_id: sortedKategoris.value.length > 0 ? sortedKategoris.value[0].id : null,
        tanggal_transaksi: new Date().toISOString().split('T')[0],
        data_json: {},
    };
    
    // Initialize data_json dengan empty values untuk setiap column
    sortedColumns.value.forEach((col) => {
        newRow.data_json[col.nama_column] = '';
    });
    
    pengajuanData.value.push(newRow);
};

// Remove row
const removeRow = (index: number) => {
    pengajuanData.value.splice(index, 1);
};

// Format tanggal untuk input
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

// Handle file upload
const handleFileUpload = async (event: Event, rowIndex: number, columnName: string) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            pengajuanData.value[rowIndex].data_json[columnName] = e.target?.result as string;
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

// Submit form
const submitting = ref(false);

const submitPengajuan = async () => {
    if (!canInputUang.value) {
        toast({ title: 'Anda tidak memiliki permission untuk membuat pengajuan', variant: 'destructive' });
        return;
    }

    // Validation
    if (pengajuanData.value.length === 0) {
        toast({ title: 'Minimal harus ada 1 data pengajuan', variant: 'destructive' });
        return;
    }

    for (let i = 0; i < pengajuanData.value.length; i++) {
        const row = pengajuanData.value[i];
        
        if (!row.laporan_kategori_id) {
            toast({ title: `Baris ${i + 1}: Kategori wajib dipilih`, variant: 'destructive' });
            return;
        }

        if (!row.tanggal_transaksi) {
            toast({ title: `Baris ${i + 1}: Tanggal wajib diisi`, variant: 'destructive' });
            return;
        }

        // Validasi required columns
        sortedColumns.value.forEach((col) => {
            if (col.is_required && (!row.data_json[col.nama_column] || row.data_json[col.nama_column] === '')) {
                toast({ title: `Baris ${i + 1}: ${col.label_column} wajib diisi`, variant: 'destructive' });
                return;
            }
        });
    }

    submitting.value = true;

    const dataToSubmit = pengajuanData.value.map((row) => {
        return {
            laporan_kategori_id: row.laporan_kategori_id,
            tanggal_transaksi: row.tanggal_transaksi,
            data_json: row.data_json,
        };
    });

    router.post(`/laporan-keuangan/templates/${props.template.id}/submit-data`, {
        data: dataToSubmit,
    }, {
        onSuccess: () => {
            toast({ title: 'Pengajuan berhasil dikirim', variant: 'success' });
            router.visit('/laporan-keuangan/templates');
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

// Initialize dengan 1 baris kosong
addRow();

const handleBack = () => {
    router.visit('/laporan-keuangan/templates');
};
</script>

<template>
    <Head :title="`Buat Pengajuan - ${template.title}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-foreground">Buat Pengajuan</h1>
                    <p class="text-sm text-muted-foreground mt-2">{{ template.title }}</p>
                    <p v-if="template.deskripsi" class="text-sm text-muted-foreground mt-1">{{ template.deskripsi }}</p>
                </div>
                <Button variant="secondary" @click="handleBack">
                    <ArrowLeft class="h-4 w-4 mr-2" />
                    Kembali
                </Button>
            </div>

            <!-- Form -->
            <Card>
                <CardHeader>
                    <CardTitle>Form Pengajuan</CardTitle>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- Info -->
                    <div class="bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                        <p class="text-sm text-blue-700 dark:text-blue-400">
                            Silakan isi form pengajuan di bawah ini. Setelah Anda submit, pengajuan akan menunggu persetujuan dari admin.
                        </p>
                    </div>

                    <!-- Data Rows -->
                    <div class="space-y-4">
                        <div v-for="(row, index) in pengajuanData" :key="index" class="border rounded-lg p-4 space-y-4">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold">Data {{ index + 1 }}</h3>
                                <Button
                                    v-if="pengajuanData.length > 1"
                                    variant="ghost"
                                    size="sm"
                                    @click="removeRow(index)"
                                    class="text-destructive hover:text-destructive"
                                >
                                    <Trash2 class="h-4 w-4 mr-2" />
                                    Hapus
                                </Button>
                            </div>

                            <!-- Kategori -->
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <Label class="col-span-full md:col-span-3">Kategori <span class="text-red-500">*</span></Label>
                                <div class="col-span-full md:col-span-9">
                                    <Select v-model="row.laporan_kategori_id">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih kategori" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="kategori in sortedKategoris"
                                                :key="kategori.id"
                                                :value="kategori.id"
                                            >
                                                {{ kategori.nama_kategori }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <!-- Tanggal Transaksi -->
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <Label class="col-span-full md:col-span-3">Tanggal Transaksi <span class="text-red-500">*</span></Label>
                                <div class="col-span-full md:col-span-9">
                                    <Input
                                        v-model="row.tanggal_transaksi"
                                        type="date"
                                        :min="formatDateForInput(template.tanggal_mulai)"
                                        :max="formatDateForInput(template.tanggal_selesai)"
                                        required
                                    />
                                </div>
                            </div>

                            <!-- Columns -->
                            <div v-for="column in sortedColumns" :key="column.id" class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <Label class="col-span-full md:col-span-3">
                                    {{ column.label_column }}
                                    <span v-if="column.is_required" class="text-red-500">*</span>
                                </Label>
                                <div class="col-span-full md:col-span-9">
                                    <!-- Image/File Upload -->
                                    <div v-if="column.tipe_column === 'image' || column.tipe_column === 'file'">
                                        <Input
                                            type="file"
                                            :accept="column.tipe_column === 'image' ? 'image/*' : undefined"
                                            @change="(e: Event) => handleFileUpload(e, index, column.nama_column)"
                                        />
                                        <div v-if="row.data_json[column.nama_column] && isImageUrl(row.data_json[column.nama_column])" class="mt-2">
                                            <img
                                                :src="row.data_json[column.nama_column]"
                                                alt="Preview"
                                                class="max-w-[200px] max-h-[200px] object-cover rounded border cursor-pointer hover:opacity-80"
                                                @click="openImageModal(row.data_json[column.nama_column])"
                                            />
                                        </div>
                                    </div>

                                    <!-- Textarea -->
                                    <textarea
                                        v-else-if="column.tipe_column === 'textarea'"
                                        v-model="row.data_json[column.nama_column]"
                                        :required="column.is_required"
                                        class="w-full px-3 py-2 border border-border rounded-md focus:outline-none focus:ring-2 focus:ring-ring"
                                        rows="3"
                                        :placeholder="`Masukkan ${column.label_column}`"
                                    />

                                    <!-- Number/Decimal with currency format -->
                                    <div v-else-if="column.tipe_column === 'number' || column.tipe_column === 'decimal'">
                                        <Input
                                            v-model.number="row.data_json[column.nama_column]"
                                            type="number"
                                            :step="column.tipe_column === 'decimal' ? '0.01' : '1'"
                                            :required="column.is_required"
                                            :placeholder="`Masukkan ${column.label_column}`"
                                            class="w-full"
                                        />
                                        <div v-if="row.data_json[column.nama_column] && column.format_number === 'currency'" class="mt-1 text-sm text-muted-foreground">
                                            {{ formatCurrency(row.data_json[column.nama_column]) }}
                                        </div>
                                    </div>

                                    <!-- Date -->
                                    <Input
                                        v-else-if="column.tipe_column === 'date'"
                                        v-model="row.data_json[column.nama_column]"
                                        type="date"
                                        :required="column.is_required"
                                        :placeholder="`Masukkan ${column.label_column}`"
                                        class="w-full"
                                    />

                                    <!-- Text (default) -->
                                    <Input
                                        v-else
                                        v-model="row.data_json[column.nama_column]"
                                        type="text"
                                        :required="column.is_required"
                                        :placeholder="`Masukkan ${column.label_column}`"
                                        class="w-full"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Row Button -->
                    <div class="flex justify-end">
                        <Button variant="outline" @click="addRow">
                            <Plus class="h-4 w-4 mr-2" />
                            Tambah Data
                        </Button>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end gap-4 pt-4 border-t">
                        <Button variant="outline" @click="handleBack">Batal</Button>
                        <Button @click="submitPengajuan" :disabled="submitting">
                            <Send class="h-4 w-4 mr-2" />
                            {{ submitting ? 'Mengirim...' : 'Kirim Pengajuan' }}
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
