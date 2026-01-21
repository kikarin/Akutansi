import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

type PermissionType = 'Add' | 'Edit' | 'Delete' | 'Detail' | 'Tabel' | 'View Tabel' | 'Input Uang' | 'Approve' | 'Reject' | 'Rekap';

export function usePermission() {
    const page = usePage();
    const can = computed(() => (page.props as any)?.can || {});

    /**
     * Check apakah user memiliki permission tertentu
     */
    const hasPermission = (permission: PermissionType): boolean => {
        return can.value[permission] === true;
    };

    /**
     * Check apakah user memiliki salah satu dari permissions yang diberikan
     */
    const hasAnyPermission = (permissions: PermissionType[]): boolean => {
        return permissions.some((permission) => hasPermission(permission));
    };

    /**
     * Check apakah user memiliki semua permissions yang diberikan
     */
    const hasAllPermissions = (permissions: PermissionType[]): boolean => {
        return permissions.every((permission) => hasPermission(permission));
    };

    // Computed properties untuk permission yang umum digunakan
    const canAdd = computed(() => hasPermission('Add'));
    const canEdit = computed(() => hasPermission('Edit'));
    const canDelete = computed(() => hasPermission('Delete'));
    const canDetail = computed(() => hasPermission('Detail'));
    const canTabel = computed(() => hasPermission('Tabel'));
    const canViewTabel = computed(() => hasPermission('View Tabel'));
    const canInputUang = computed(() => hasPermission('Input Uang'));
    const canApprove = computed(() => hasPermission('Approve'));
    const canReject = computed(() => hasPermission('Reject'));
    const canRekap = computed(() => hasPermission('Rekap'));

    return {
        can,
        hasPermission,
        hasAnyPermission,
        hasAllPermissions,
        canAdd,
        canEdit,
        canDelete,
        canDetail,
        canTabel,
        canViewTabel,
        canInputUang,
        canApprove,
        canReject,
        canRekap,
    };
}

