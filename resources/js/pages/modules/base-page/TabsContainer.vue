<script setup lang="ts">
import { ref, provide, computed } from 'vue';

export interface TabItem {
    key: string;
    label: string;
    icon?: any;
}

const props = defineProps<{
    tabs: TabItem[];
    defaultTab?: string;
}>();

const emit = defineEmits<{
    (e: 'change', tab: string): void;
}>();

const activeTab = ref(props.defaultTab || props.tabs[0]?.key || '');

const setActiveTab = (key: string) => {
    activeTab.value = key;
    emit('change', key);
};

provide('activeTab', activeTab);
provide('setActiveTab', setActiveTab);

defineExpose({ activeTab, setActiveTab });
</script>

<template>
    <div class="w-full">
        <!-- Tab Headers -->
        <div class="flex border-b border-border bg-muted/30 rounded-t-lg">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                @click="setActiveTab(tab.key)"
                :class="[
                    'flex items-center gap-2 px-6 py-3 text-sm font-medium transition-all relative',
                    activeTab === tab.key
                        ? 'text-primary bg-background border-b-2 border-primary -mb-[1px] rounded-t-lg'
                        : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                ]"
            >
                <component v-if="tab.icon" :is="tab.icon" class="h-4 w-4" />
                {{ tab.label }}
            </button>
        </div>
        
        <!-- Tab Content -->
        <div class="bg-background rounded-b-lg">
            <slot :activeTab="activeTab" />
        </div>
    </div>
</template>

