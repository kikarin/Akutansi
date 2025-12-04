<script setup lang="ts">
import PageEdit from '@/pages/modules/base-page/PageEdit.vue';
import Form from './Form.vue';

const props = defineProps<{
    item: Record<string, any>;
    tipe_column_options?: Record<string, string>;
    format_number_options?: Record<string, string>;
}>();

const breadcrumbs = [
    { title: 'Laporan Keuangan', href: '/laporan-keuangan/templates' },
    { title: 'Edit Template', href: `/laporan-keuangan/templates/${props.item.id}/edit` },
];
</script>

<template>
    <PageEdit title="Template" :breadcrumbs="breadcrumbs" back-url="/laporan-keuangan/templates">
        <Form
            mode="edit"
            :initial-data="item"
            :tipe-column-options="tipe_column_options || {}"
            :format-number-options="format_number_options || {}"
        />
    </PageEdit>
</template>

