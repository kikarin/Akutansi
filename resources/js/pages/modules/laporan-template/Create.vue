<script setup lang="ts">
import PageCreate from '@/pages/modules/base-page/PageCreate.vue';
import Form from './Form.vue';

defineProps<{
    tipe_column_options?: Record<string, string>;
    format_number_options?: Record<string, string>;
}>();

const breadcrumbs = [
    { title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' },
    { title: 'Create Template', href: '/laporan-keuangan/templates/create' },
];
</script>

<template>
    <PageCreate title="Create Template" :breadcrumbs="breadcrumbs" back-url="/laporan-keuangan/templates">
        <Form
            mode="create"
            :tipe-column-options="tipe_column_options || {}"
            :format-number-options="format_number_options || {}"
        />
    </PageCreate>
</template>

