<script setup lang="ts">
import { useHandleFormSave } from '@/composables/useHandleFormSave';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import SelectInput from '@/pages/modules/components/form/SelectInput.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useToast } from '@/components/ui/toast/useToast';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { AlertCircle, Plus, Trash2, GripVertical } from 'lucide-vue-next';
import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { router } from '@inertiajs/vue3';
import ButtonsForm from '@/pages/modules/base-page/ButtonsForm.vue';

const { save } = useHandleFormSave();
const { toast } = useToast();

const props = defineProps<{
    mode: 'create' | 'edit';
    initialData?: Record<string, any>;
    tipe_column_options?: Record<string, string>;
    format_number_options?: Record<string, string>;
}>();

// Form data - menggunakan reactive ref
const formData = ref({
    title: '',
    tanggal_mulai: '',
    tanggal_selesai: '',
    deskripsi: '',
    kategoris: [] as any[],
    columns: [] as any[],
});

// Format tanggal untuk input (YYYY-MM-DD)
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

// Initialize formData dari initialData - menggunakan computed untuk reactivity
const initializeFormData = () => {
    if (props.initialData) {
        return {
            title: props.initialData.title || '',
            tanggal_mulai: formatDateForInput(props.initialData.tanggal_mulai) || '',
            tanggal_selesai: formatDateForInput(props.initialData.tanggal_selesai) || '',
            deskripsi: props.initialData.deskripsi || '',
            kategoris: props.initialData.kategoris ? [...props.initialData.kategoris] : [],
            columns: props.initialData.columns ? props.initialData.columns.map((col: any) => ({
                ...col,
                tipe_column: col.tipe_column || 'text',
                format_number: col.format_number || 'number',
                atributs: col.atributs || {},
            })) : [],
        };
    }
    return {
        title: '',
        tanggal_mulai: '',
        tanggal_selesai: '',
        deskripsi: '',
        kategoris: [],
        columns: [],
    };
};

formData.value = initializeFormData();

// Cleanup saat component unmount
onBeforeUnmount(() => {
    // Reset formData untuk menghindari memory leak dan DOM access errors
    formData.value = {
        title: '',
        tanggal_mulai: '',
        tanggal_selesai: '',
        deskripsi: '',
        kategoris: [],
        columns: [],
    };
});

// Form errors
const formErrors = ref<Record<string, string>>({});

// Default options jika props tidak tersedia
const defaultTipeColumnOptions = {
    'text': 'Text',
    'number': 'Number',
    'decimal': 'Decimal',
    'date': 'Date',
    'file': 'File',
    'image': 'Image (Foto)',
    'textarea': 'Textarea',
};

const defaultFormatNumberOptions = {
    'number': 'Number Biasa',
    'currency': 'Currency (IDR/RP)',
};

// Tipe column options - menggunakan computed untuk reactivity dengan fallback
const tipeColumnOptions = computed(() => {
    try {
        const options = props.tipe_column_options || defaultTipeColumnOptions;
        if (!options || typeof options !== 'object' || Array.isArray(options)) {
            return Object.entries(defaultTipeColumnOptions).map(([value, label]) => ({
                value: String(value),
                label: String(label),
            }));
        }
        const entries = Object.entries(options);
        if (entries.length === 0) {
            return Object.entries(defaultTipeColumnOptions).map(([value, label]) => ({
                value: String(value),
                label: String(label),
            }));
        }
        return entries.map(([value, label]) => ({
            value: String(value),
            label: String(label),
        }));
    } catch (error) {
        console.error('Error processing tipeColumnOptions:', error);
        return Object.entries(defaultTipeColumnOptions).map(([value, label]) => ({
            value: String(value),
            label: String(label),
        }));
    }
});

// Format number options - menggunakan computed untuk reactivity dengan fallback
const formatNumberOptions = computed(() => {
    try {
        const options = props.format_number_options || defaultFormatNumberOptions;
        if (!options || typeof options !== 'object' || Array.isArray(options)) {
            return Object.entries(defaultFormatNumberOptions).map(([value, label]) => ({
                value: String(value),
                label: String(label),
            }));
        }
        const entries = Object.entries(options);
        if (entries.length === 0) {
            return Object.entries(defaultFormatNumberOptions).map(([value, label]) => ({
                value: String(value),
                label: String(label),
            }));
        }
        return entries.map(([value, label]) => ({
            value: String(value),
            label: String(label),
        }));
    } catch (error) {
        console.error('Error processing formatNumberOptions:', error);
        return Object.entries(defaultFormatNumberOptions).map(([value, label]) => ({
            value: String(value),
            label: String(label),
        }));
    }
});

// Add kategori
const addKategori = () => {
    const newKategori = {
        id: undefined,
        nama_kategori: '',
        urutan: formData.value.kategoris.length + 1,
        deskripsi: '',
        _tempId: `kat-${Date.now()}-${Math.random()}`, // Temporary ID untuk key stability
    };
    formData.value.kategoris.push(newKategori);
};

// Remove kategori
const removeKategori = (index: number) => {
    formData.value.kategoris.splice(index, 1);
    // Update urutan
    formData.value.kategoris.forEach((kategori: any, idx: number) => {
        kategori.urutan = idx + 1;
    });
};

// Add column
const addColumn = () => {
    const newColumn = {
        id: undefined,
        nama_column: '',
        label_column: '',
        tipe_column: 'text' as string,
        format_number: 'number' as string,
        urutan: formData.value.columns.length + 1,
        is_required: false,
        is_visible: true,
        deskripsi: '',
        atributs: {} as Record<string, any>,
        _tempId: `col-${Date.now()}-${Math.random()}`, // Temporary ID untuk key stability
    };
    formData.value.columns.push(newColumn);
};

// Remove column
const removeColumn = (index: number) => {
    formData.value.columns.splice(index, 1);
    // Update urutan
    formData.value.columns.forEach((column: any, idx: number) => {
        column.urutan = idx + 1;
    });
};

// Update atribut column
const updateColumnAtribut = (columnIndex: number, key: string, value: any) => {
    if (!formData.value.columns[columnIndex].atributs) {
        formData.value.columns[columnIndex].atributs = {};
    }
    if (value === null || value === '') {
        delete formData.value.columns[columnIndex].atributs[key];
    } else {
        formData.value.columns[columnIndex].atributs[key] = value;
    }
};

// Get atribut value
const getAtributValue = (column: any, key: string) => {
    return column.atributs?.[key] || '';
};

// Check if column is number type
const isNumberType = (tipe: string) => {
    return ['number', 'decimal'].includes(tipe);
};

// Helper untuk update tipe column dengan proper reactivity
const updateTipeColumn = (column: any, val: string) => {
    column.tipe_column = val;
    // Reset format_number jika bukan number type
    if (!isNumberType(val)) {
        column.format_number = 'number';
    }
};

// Helper untuk update format number
const updateFormatNumber = (column: any, val: string) => {
    column.format_number = val;
};

// Handle submit
const handleSubmit = (e: Event) => {
    e.preventDefault();
    formErrors.value = {};

    // Validation
    let isValid = true;
    const localErrors: Record<string, string> = {};

    if (!formData.value.title) {
        isValid = false;
        localErrors.title = 'Title wajib diisi';
    }

    if (!formData.value.tanggal_mulai) {
        isValid = false;
        localErrors.tanggal_mulai = 'Tanggal mulai wajib diisi';
    }

    if (!formData.value.tanggal_selesai) {
        isValid = false;
        localErrors.tanggal_selesai = 'Tanggal selesai wajib diisi';
    }

    if (formData.value.tanggal_mulai && formData.value.tanggal_selesai) {
        const mulai = new Date(formData.value.tanggal_mulai);
        const selesai = new Date(formData.value.tanggal_selesai);
        if (mulai > selesai) {
            isValid = false;
            localErrors.tanggal_selesai = 'Tanggal selesai harus setelah tanggal mulai';
        }
    }

    if (formData.value.kategoris.length === 0) {
        isValid = false;
        localErrors.kategoris = 'Minimal harus ada 1 kategori';
    }

    formData.value.kategoris.forEach((kategori: any, index: number) => {
        if (!kategori.nama_kategori) {
            isValid = false;
            localErrors[`kategoris.${index}.nama_kategori`] = 'Nama kategori wajib diisi';
        }
    });

    if (formData.value.columns.length === 0) {
        isValid = false;
        localErrors.columns = 'Minimal harus ada 1 column';
    }

    formData.value.columns.forEach((column: any, index: number) => {
        if (!column.nama_column) {
            isValid = false;
            localErrors[`columns.${index}.nama_column`] = 'Nama column wajib diisi';
        }
        if (!column.label_column) {
            isValid = false;
            localErrors[`columns.${index}.label_column`] = 'Label column wajib diisi';
        }
        if (!column.tipe_column) {
            isValid = false;
            localErrors[`columns.${index}.tipe_column`] = 'Tipe column wajib diisi';
        }
    });

    if (!isValid) {
        toast({ title: 'Data tidak valid', variant: 'destructive' });
        formErrors.value = localErrors;
        return;
    }

    // Prepare data untuk dikirim
    const submitData: Record<string, any> = {
        title: formData.value.title,
        tanggal_mulai: formData.value.tanggal_mulai,
        tanggal_selesai: formData.value.tanggal_selesai,
        deskripsi: formData.value.deskripsi || null,
        kategoris: formData.value.kategoris.map((k: any) => ({
            id: k.id || null, // Include ID untuk update
            nama_kategori: k.nama_kategori,
            urutan: k.urutan || 0,
            deskripsi: k.deskripsi || null,
        })),
        columns: formData.value.columns.map((c: any) => {
            // Pastikan atributs adalah object, bukan array
            let atributs = c.atributs || {};
            if (Array.isArray(atributs)) {
                // Jika atributs adalah array, convert ke object
                atributs = {};
            }
            // Pastikan atributs adalah plain object
            if (typeof atributs !== 'object' || atributs === null) {
                atributs = {};
            }
            
            return {
                id: c.id || null, // Include ID untuk update
                nama_column: c.nama_column,
                label_column: c.label_column,
                tipe_column: c.tipe_column,
                format_number: c.format_number || 'number',
                urutan: c.urutan || 0,
                is_required: c.is_required || false,
                is_visible: c.is_visible !== undefined ? c.is_visible : true,
                deskripsi: c.deskripsi || null,
                atributs: atributs,
            };
        }),
    };

    if (props.mode === 'edit' && props.initialData?.id) {
        submitData.id = props.initialData.id;
    }

    save(submitData, {
        url: '/laporan-keuangan/templates',
        mode: props.mode,
        id: props.initialData?.id,
        successMessage: props.mode === 'create' ? 'Template berhasil ditambahkan' : 'Template berhasil diperbarui',
        errorMessage: props.mode === 'create' ? 'Gagal menyimpan template' : 'Gagal memperbarui template',
        redirectUrl: '/laporan-keuangan/templates',
        setFormErrors: (errors: Record<string, string>) => {
            formErrors.value = errors;
        },
        onSuccess: () => {
            // Force reload untuk menghindari error component unmount
            setTimeout(() => {
                router.visit('/laporan-keuangan/templates', {
                    replace: true,
                    preserveState: false,
                    preserveScroll: false,
                });
            }, 100);
        },
    });
};

// Handle cancel dengan proper cleanup
const handleCancel = () => {
    // Use replace: true dan preserveState: false untuk menghindari error
    // Gunakan setTimeout untuk memastikan semua cleanup selesai
    setTimeout(() => {
        router.visit('/laporan-keuangan/templates', {
            replace: true,
            preserveState: false,
            preserveScroll: false,
        });
    }, 50);
};
</script>

<template>
    <div class="w-full space-y-6">
        <!-- ALERT ERROR -->
        <Alert v-if="Object.keys(formErrors).length" variant="destructive" class="mb-4 shadow-none hover:shadow-none">
            <AlertCircle class="h-4 w-4" />
            <AlertTitle>Error</AlertTitle>
            <AlertDescription>
                <ul class="list-disc pl-5">
                    <li v-for="(msg, field) in formErrors" :key="field">{{ msg }}</li>
                </ul>
            </AlertDescription>
        </Alert>

        <form @submit="handleSubmit" class="space-y-6">
            <!-- Basic Information -->
            <Card>
                <CardHeader>
                    <CardTitle>Informasi Dasar</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <Label class="col-span-full md:col-span-4">Title <span class="text-red-500">*</span></Label>
                        <div class="col-span-full md:col-span-8">
                            <Input v-model="formData.title" placeholder="Masukkan title template" required />
                            <p v-if="formErrors.title" class="text-sm text-red-500 mt-1">{{ formErrors.title }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <Label class="col-span-full md:col-span-4">Tanggal Mulai <span class="text-red-500">*</span></Label>
                        <div class="col-span-full md:col-span-8">
                            <Input v-model="formData.tanggal_mulai" type="date" required />
                            <p v-if="formErrors.tanggal_mulai" class="text-sm text-red-500 mt-1">{{ formErrors.tanggal_mulai }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <Label class="col-span-full md:col-span-4">Tanggal Selesai <span class="text-red-500">*</span></Label>
                        <div class="col-span-full md:col-span-8">
                            <Input v-model="formData.tanggal_selesai" type="date" required />
                            <p v-if="formErrors.tanggal_selesai" class="text-sm text-red-500 mt-1">{{ formErrors.tanggal_selesai }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        <Label class="col-span-full md:col-span-4">Deskripsi</Label>
                        <div class="col-span-full md:col-span-8">
                            <textarea
                                v-model="formData.deskripsi"
                                placeholder="Masukkan deskripsi (opsional)"
                                rows="3"
                                class="border-input bg-background text-foreground placeholder:text-muted-foreground focus-visible:ring-ring min-h-[100px] w-full rounded-md border px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Kategoris -->
            <Card>
                <CardHeader class="flex items-center justify-between">
                    <CardTitle>Kategoris <span class="text-red-500">*</span></CardTitle>
                    <Button type="button" variant="outline" size="sm" @click="addKategori">
                        <Plus class="h-4 w-4 mr-2" />
                        Tambah Kategori
                    </Button>
                </CardHeader>
                <CardContent class="space-y-4">
                    <p v-if="formErrors.kategoris" class="text-sm text-red-500">{{ formErrors.kategoris }}</p>
                    <div v-if="formData.kategoris.length === 0" class="text-sm text-muted-foreground text-center py-4">
                        Belum ada kategori. Klik "Tambah Kategori" untuk menambahkan.
                    </div>
                    <div v-for="(kategori, index) in formData.kategoris" :key="kategori.id || kategori._tempId || `kategori-new-${index}`" class="border rounded-lg p-4 space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <GripVertical class="h-4 w-4 text-muted-foreground" />
                                <span class="text-sm font-medium">Kategori {{ index + 1 }}</span>
                            </div>
                            <Button type="button" variant="ghost" size="sm" @click="removeKategori(index)" v-if="formData.kategoris.length > 1">
                                <Trash2 class="h-4 w-4 text-red-500" />
                            </Button>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Nama Kategori <span class="text-red-500">*</span></Label>
                            <div class="col-span-full md:col-span-8">
                                <Input v-model="kategori.nama_kategori" placeholder="Masukkan nama kategori" required />
                                <p v-if="formErrors[`kategoris.${index}.nama_kategori`]" class="text-sm text-red-500 mt-1">
                                    {{ formErrors[`kategoris.${index}.nama_kategori`] }}
                                </p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Urutan</Label>
                            <div class="col-span-full md:col-span-8">
                                <Input v-model.number="kategori.urutan" type="number" min="1" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Deskripsi</Label>
                            <div class="col-span-full md:col-span-8">
                                <textarea
                                    v-model="kategori.deskripsi"
                                    placeholder="Masukkan deskripsi (opsional)"
                                    rows="2"
                                    class="border-input bg-background text-foreground placeholder:text-muted-foreground focus-visible:ring-ring min-h-[60px] w-full rounded-md border px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                />
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Columns -->
            <Card>
                <CardHeader class="flex items-center justify-between">
                    <CardTitle>Columns <span class="text-red-500">*</span></CardTitle>
                    <Button type="button" variant="outline" size="sm" @click="addColumn">
                        <Plus class="h-4 w-4 mr-2" />
                        Tambah Column
                    </Button>
                </CardHeader>
                <CardContent class="space-y-4">
                    <p v-if="formErrors.columns" class="text-sm text-red-500">{{ formErrors.columns }}</p>
                    <div v-if="formData.columns.length === 0" class="text-sm text-muted-foreground text-center py-4">
                        Belum ada column. Klik "Tambah Column" untuk menambahkan.
                    </div>
                    <div v-for="(column, index) in formData.columns" :key="column.id || column._tempId || `column-new-${index}`" class="border rounded-lg p-4 space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <GripVertical class="h-4 w-4 text-muted-foreground" />
                                <span class="text-sm font-medium">Column {{ index + 1 }}</span>
                            </div>
                            <Button type="button" variant="ghost" size="sm" @click="removeColumn(index)" v-if="formData.columns.length > 1">
                                <Trash2 class="h-4 w-4 text-red-500" />
                            </Button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Nama Column <span class="text-red-500">*</span></Label>
                            <div class="col-span-full md:col-span-8">
                                <Input v-model="column.nama_column" placeholder="Masukkan nama column" required />
                                <p v-if="formErrors[`columns.${index}.nama_column`]" class="text-sm text-red-500 mt-1">
                                    {{ formErrors[`columns.${index}.nama_column`] }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Label Column <span class="text-red-500">*</span></Label>
                            <div class="col-span-full md:col-span-8">
                                <Input v-model="column.label_column" placeholder="Masukkan label column" required />
                                <p v-if="formErrors[`columns.${index}.label_column`]" class="text-sm text-red-500 mt-1">
                                    {{ formErrors[`columns.${index}.label_column`] }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Tipe Column <span class="text-red-500">*</span></Label>
                            <div class="col-span-full md:col-span-8">
                                <SelectInput
                                    :key="`tipe-select-${column.id || column._tempId || index}`"
                                    :model-value="column.tipe_column || 'text'"
                                    @update:modelValue="(val: string) => { column.tipe_column = val; if (!isNumberType(val)) { column.format_number = 'number'; } }"
                                    :options="tipeColumnOptions"
                                    placeholder="Pilih tipe column"
                                    :required="true"
                                />
                                <p v-if="formErrors[`columns.${index}.tipe_column`]" class="text-sm text-red-500 mt-1">
                                    {{ formErrors[`columns.${index}.tipe_column`] }}
                                </p>
                            </div>
                        </div>

                        <!-- Format Number (hanya untuk number/decimal) -->
                        <div v-if="isNumberType(column.tipe_column)" class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Format Number</Label>
                            <div class="col-span-full md:col-span-8">
                                <SelectInput
                                    :key="`format-select-${column.id || column._tempId || index}`"
                                    :model-value="column.format_number || 'number'"
                                    @update:modelValue="(val: string) => { column.format_number = val; }"
                                    :options="formatNumberOptions"
                                    placeholder="Pilih format number"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Urutan</Label>
                            <div class="col-span-full md:col-span-8">
                                <Input v-model.number="column.urutan" type="number" min="1" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Options</Label>
                            <div class="col-span-full md:col-span-8 space-y-2">
                                <div class="flex items-center space-x-2">
                                    <Checkbox v-model:checked="column.is_required" :id="`required-${index}`" />
                                    <Label :for="`required-${index}`" class="text-sm font-normal">Required</Label>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <Checkbox v-model:checked="column.is_visible" :id="`visible-${index}`" />
                                    <Label :for="`visible-${index}`" class="text-sm font-normal">Visible</Label>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <Label class="col-span-full md:col-span-4">Deskripsi</Label>
                            <div class="col-span-full md:col-span-8">
                                <textarea
                                    v-model="column.deskripsi"
                                    placeholder="Masukkan deskripsi (opsional)"
                                    rows="2"
                                    class="border-input bg-background text-foreground placeholder:text-muted-foreground focus-visible:ring-ring min-h-[60px] w-full rounded-md border px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                />
                            </div>
                        </div>

                        <!-- Atributs (untuk berbagai tipe column) -->
                        <div class="border-t pt-4 space-y-4">
                            <Label class="text-sm font-medium">Atributs (Opsional)</Label>

                            <!-- Text/Textarea: max_length, placeholder -->
                            <template v-if="['text', 'textarea'].includes(column.tipe_column)">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Max Length</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            type="number"
                                            :value="getAtributValue(column, 'max_length')"
                                            @input="(e: any) => updateColumnAtribut(index, 'max_length', e.target.value ? Number(e.target.value) : null)"
                                            placeholder="Masukkan max length"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Placeholder</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            :value="getAtributValue(column, 'placeholder')"
                                            @input="(e: any) => updateColumnAtribut(index, 'placeholder', e.target.value || null)"
                                            placeholder="Masukkan placeholder"
                                        />
                                    </div>
                                </div>
                            </template>

                            <!-- Number/Decimal: min_value, max_value, placeholder -->
                            <template v-if="isNumberType(column.tipe_column)">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Min Value</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            type="number"
                                            :value="getAtributValue(column, 'min_value')"
                                            @input="(e: any) => updateColumnAtribut(index, 'min_value', e.target.value ? Number(e.target.value) : null)"
                                            placeholder="Masukkan min value"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Max Value</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            type="number"
                                            :value="getAtributValue(column, 'max_value')"
                                            @input="(e: any) => updateColumnAtribut(index, 'max_value', e.target.value ? Number(e.target.value) : null)"
                                            placeholder="Masukkan max value"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Placeholder</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            :value="getAtributValue(column, 'placeholder')"
                                            @input="(e: any) => updateColumnAtribut(index, 'placeholder', e.target.value || null)"
                                            placeholder="Masukkan placeholder"
                                        />
                                    </div>
                                </div>
                            </template>

                            <!-- Date: min_date, max_date, placeholder -->
                            <template v-if="column.tipe_column === 'date'">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Min Date</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            type="date"
                                            :value="getAtributValue(column, 'min_date')"
                                            @input="(e: any) => updateColumnAtribut(index, 'min_date', e.target.value || null)"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Max Date</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            type="date"
                                            :value="getAtributValue(column, 'max_date')"
                                            @input="(e: any) => updateColumnAtribut(index, 'max_date', e.target.value || null)"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Placeholder</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            :value="getAtributValue(column, 'placeholder')"
                                            @input="(e: any) => updateColumnAtribut(index, 'placeholder', e.target.value || null)"
                                            placeholder="Masukkan placeholder"
                                        />
                                    </div>
                                </div>
                            </template>

                            <!-- File/Image: file_types, max_size, placeholder -->
                            <template v-if="['file', 'image'].includes(column.tipe_column)">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">File Types (comma separated)</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            :value="getAtributValue(column, 'file_types')"
                                            @input="(e: any) => updateColumnAtribut(index, 'file_types', e.target.value || null)"
                                            placeholder="Contoh: jpg,png,pdf atau jpg,png untuk foto"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Max Size (KB)</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            type="number"
                                            :value="getAtributValue(column, 'max_size')"
                                            @input="(e: any) => updateColumnAtribut(index, 'max_size', e.target.value ? Number(e.target.value) : null)"
                                            placeholder="Masukkan max size dalam KB"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                                    <Label class="col-span-full md:col-span-4">Placeholder</Label>
                                    <div class="col-span-full md:col-span-8">
                                        <Input
                                            :value="getAtributValue(column, 'placeholder')"
                                            @input="(e: any) => updateColumnAtribut(index, 'placeholder', e.target.value || null)"
                                            placeholder="Masukkan placeholder"
                                        />
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Buttons -->
            <div class="flex justify-end gap-2">
                <ButtonsForm @save="handleSubmit" @cancel="handleCancel" />
            </div>
        </form>
    </div>
</template>
