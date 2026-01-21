<script setup lang="ts">
import { useToast } from '@/components/ui/toast/useToast';
import PageIndex from '@/pages/modules/base-page/PageIndex.vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';
import { usePermission } from '@/composables/usePermission';

const { canTabel, canDetail, canEdit, canDelete, canAdd, canViewTabel, canInputUang, canApprove, canReject, canRekap } = usePermission();
const { toast } = useToast();

const breadcrumbs = [{ title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' }];

const columns = [
    { key: 'title', label: 'Title' },
    {
        key: 'periode',
        label: 'Periode',
        format: (row: any) => {
            if (!row.tanggal_mulai || !row.tanggal_selesai) return '-';
            const mulai = new Date(row.tanggal_mulai).toLocaleDateString('id-ID');
            const selesai = new Date(row.tanggal_selesai).toLocaleDateString('id-ID');
            return `${mulai} - ${selesai}`;
        },
    },
    {
        key: 'kategoris',
        label: 'Jumlah Kategori',
        sortable: false,
        format: (row: any) => {
            return row.kategoris_count || 0;
        },
    },
    {
        key: 'columns',
        label: 'Jumlah Column',
        sortable: false,
        format: (row: any) => {
            return row.columns_count || 0;
        },
    },
];

const selected = ref<number[]>([]);
const pageIndex = ref();

const actions = (row: any) => {
    const baseActions: Array<{ label: string; onClick: () => void }> = [];

    // Detail action
    if (canDetail.value) {
        baseActions.push({
            label: 'Detail',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}`),
        });
    }

    // Edit action
    if (canEdit.value) {
        baseActions.push({
            label: 'Edit',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}/edit`),
        });
    }

    // Delete action
    if (canDelete.value) {
        baseActions.push({
            label: 'Delete',
            onClick: () => pageIndex.value.handleDeleteRow(row),
        });
    }

    // Lihat Tabel action (view only)
    if (canViewTabel.value && !canTabel.value) {
        baseActions.push({
            label: 'Lihat Tabel',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}/tabel`),
        });
    }

    // Tabel action (edit tabel) - untuk admin
    if (canTabel.value) {
        baseActions.push({
            label: 'Edit Tabel',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}/tabel`),
        });
    }

    // Buat Pengajuan action - untuk users dengan permission Input Uang
    // Tampilkan jika user punya permission Input Uang
    // (tidak perlu cek !canTabel karena bisa saja admin juga mau buat pengajuan untuk testing)
    if (canInputUang.value) {
        baseActions.push({
            label: 'Buat Pengajuan',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}/pengajuan`),
        });
    }

    // Approval action - untuk admin dengan permission Approve/Reject
    if ((canApprove.value || canReject.value) && canRekap.value) {
        baseActions.push({
            label: 'Persetujuan',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}/approval`),
        });
    }

    // Rekap action - untuk users melihat pengajuan mereka
    if (canInputUang.value || canRekap.value) {
        baseActions.push({
            label: 'Rekap',
            onClick: () => router.visit(`/laporan-keuangan/templates/${row.id}/rekap`),
        });
    }

    return baseActions;
};

const deleteSelected = async () => {
    if (!selected.value.length) {
        return toast({ title: 'Pilih data yang akan dihapus', variant: 'destructive' });
    }

    try {
        const response = await axios.post('/laporan-keuangan/templates/destroy-selected', {
            ids: selected.value,
        });

        selected.value = [];
        pageIndex.value?.fetchData();

        const message = response.data?.message || 'Data berhasil dihapus';
        toast({
            title: message,
            variant: 'success',
        });
    } catch (error: any) {
        console.error('Gagal menghapus data:', error);

        const message = error.response?.data?.message || error.message || 'Gagal menghapus data';
        toast({
            title: message,
            variant: 'destructive',
        });
    }
};

const deleteTemplate = async (row: any) => {
    await router.delete(`/laporan-keuangan/templates/${row.id}`, {
        onSuccess: () => {
            toast({ title: 'Data berhasil dihapus', variant: 'success' });
            pageIndex.value?.fetchData();
        },
        onError: (errors: any) => {
            const message = errors?.message || 'Gagal menghapus data.';
            toast({ title: message, variant: 'destructive' });
        },
    });
};
</script>

<template>
    <div class="space-y-4">
        <PageIndex
            title="Laporan Template"
            :breadcrumbs="breadcrumbs"
            :columns="columns"
            :create-url="canAdd ? '/laporan-keuangan/templates/create' : ''"
            :actions="actions"
            :selected="selected"
            @update:selected="(val: number[]) => (selected = val)"
            :on-delete-selected="canDelete ? deleteSelected : undefined"
            api-endpoint="/api/laporan-keuangan/templates"
            ref="pageIndex"
            :on-delete-row-confirm="canDelete ? deleteTemplate : undefined"
        />
    </div>
</template>

