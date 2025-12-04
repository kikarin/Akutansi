<script setup lang="ts">
import { useToast } from '@/components/ui/toast/useToast';
import PageShow from '@/pages/modules/base-page/PageShow.vue';
import { router, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { usePermission } from '@/composables/usePermission';

const { canTabel } = usePermission();
const { toast } = useToast();

const props = defineProps<{
    item: {
        id: number;
        title: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
        deskripsi?: string;
        kategoris?: Array<{
            id: number;
            nama_kategori: string;
            urutan: number;
            deskripsi?: string;
        }>;
        columns?: Array<{
            id: number;
            nama_column: string;
            label_column: string;
            tipe_column: string;
            format_number: string;
            urutan: number;
            is_required: boolean;
            is_visible: boolean;
            deskripsi?: string;
        }>;
        created_at: string;
        created_by_user?: {
            id: number;
            name: string;
        } | null;
        updated_at: string;
        updated_by_user?: {
            id: number;
            name: string;
        } | null;
    };
}>();

const template = computed(() => props.item);

const breadcrumbs = [
    { title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' },
    { title: 'Detail Template', href: `/laporan-keuangan/templates/${props.item.id}` },
];

const fields = computed(() => {
    const periode = template.value.tanggal_mulai && template.value.tanggal_selesai
        ? `${new Date(template.value.tanggal_mulai).toLocaleDateString('id-ID')} - ${new Date(template.value.tanggal_selesai).toLocaleDateString('id-ID')}`
        : '-';

    return [
        { label: 'Title', value: template.value?.title || '-' },
        { label: 'Periode', value: periode },
        { label: 'Deskripsi', value: template.value?.deskripsi || '-' },
        {
            label: 'Jumlah Kategori',
            value: template.value?.kategoris?.length || 0,
        },
        {
            label: 'Jumlah Column',
            value: template.value?.columns?.length || 0,
        },
    ];
});

const actionFields = [
    { label: 'Created At', value: new Date(props.item.created_at).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' }) },
    { label: 'Created By', value: props.item.created_by_user?.name || '-' },
    { label: 'Updated At', value: new Date(props.item.updated_at).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' }) },
    { label: 'Updated By', value: props.item.updated_by_user?.name || '-' },
];

const handleEdit = () => {
    router.visit(`/laporan-keuangan/templates/${props.item.id}/edit`);
};

const handleDelete = () => {
    router.delete(`/laporan-keuangan/templates/${props.item.id}`, {
        onSuccess: () => {
            toast({ title: 'Template berhasil dihapus', variant: 'success' });
            router.visit('/laporan-keuangan/templates');
        },
        onError: () => {
            toast({ title: 'Gagal menghapus template', variant: 'destructive' });
        },
    });
};
</script>

<template>
    <PageShow
        title="Template"
        :breadcrumbs="breadcrumbs"
        :fields="fields"
        :action-fields="actionFields"
        :back-url="'/laporan-keuangan/templates'"
        :on-edit="handleEdit"
        :on-delete="handleDelete"
    >
        <template #custom>
            <!-- Kategoris -->
            <div v-if="template.kategoris && template.kategoris.length > 0" class="mt-6 space-y-4">
                <h3 class="text-sm font-semibold">Kategoris</h3>
                <div class="space-y-2">
                    <div
                        v-for="kategori in template.kategoris"
                        :key="kategori.id"
                        class="border rounded-lg p-3 bg-muted/50"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-medium">{{ kategori.nama_kategori }}</span>
                                <span class="text-xs text-muted-foreground ml-2">(Urutan: {{ kategori.urutan }})</span>
                            </div>
                        </div>
                        <p v-if="kategori.deskripsi" class="text-sm text-muted-foreground mt-1">{{ kategori.deskripsi }}</p>
                    </div>
                </div>
            </div>

            <!-- Columns -->
            <div v-if="template.columns && template.columns.length > 0" class="mt-6 space-y-4">
                <h3 class="text-sm font-semibold">Columns</h3>
                <div class="space-y-2">
                    <div
                        v-for="column in template.columns"
                        :key="column.id"
                        class="border rounded-lg p-3 bg-muted/50"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-medium">{{ column.label_column }}</span>
                                <span class="text-xs text-muted-foreground ml-2">
                                    ({{ column.nama_column }} - {{ column.tipe_column }})
                                </span>
                                <span v-if="column.format_number === 'currency'" class="text-xs text-blue-600 ml-2">
                                    [Currency IDR/RP]
                                </span>
                            </div>
                            <div class="flex gap-2">
                                <span
                                    v-if="column.is_required"
                                    class="text-xs px-2 py-1 bg-red-100 text-red-800 rounded-full"
                                >
                                    Required
                                </span>
                                <span
                                    v-if="!column.is_visible"
                                    class="text-xs px-2 py-1 bg-gray-100 text-gray-800 rounded-full"
                                >
                                    Hidden
                                </span>
                            </div>
                        </div>
                        <p v-if="column.deskripsi" class="text-sm text-muted-foreground mt-1">{{ column.deskripsi }}</p>
                    </div>
                </div>
            </div>

            <!-- Action Tabel -->
            <div v-if="canTabel" class="mt-6">
                <Link
                    :href="`/laporan-keuangan/templates/${template.id}/tabel`"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700"
                >
                    Lihat Tabel
                </Link>
            </div>
        </template>
    </PageShow>
</template>

