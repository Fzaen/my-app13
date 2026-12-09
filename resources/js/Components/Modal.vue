<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const modal = ref(null);
let previouslyFocusedElement = null;
const focusableSelector =
    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const handleKeydown = (event) => {
    if (!props.show) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        close();

        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const focusableElements = Array.from(
        modal.value?.querySelectorAll(focusableSelector) ?? [],
    );

    if (focusableElements.length === 0) {
        event.preventDefault();
        modal.value?.focus();

        return;
    }

    const firstElement = focusableElements[0];
    const lastElement = focusableElements[focusableElements.length - 1];
    const activeElement = document.activeElement;

    if (
        event.shiftKey &&
        (activeElement === firstElement ||
            activeElement === modal.value ||
            !modal.value?.contains(activeElement))
    ) {
        event.preventDefault();
        lastElement.focus();
    } else if (
        !event.shiftKey &&
        (activeElement === lastElement ||
            !modal.value?.contains(activeElement))
    ) {
        event.preventDefault();
        firstElement.focus();
    }
};

const focusModal = () => {
    const firstFocusableElement =
        modal.value?.querySelector(focusableSelector);

    (firstFocusableElement ?? modal.value)?.focus();
};

watch(
    () => props.show,
    async (show) => {
        if (show) {
            previouslyFocusedElement = document.activeElement;
            document.body.style.overflow = 'hidden';
            await nextTick();
            focusModal();

            return;
        }

        document.body.style.overflow = '';

        if (
            previouslyFocusedElement instanceof HTMLElement &&
            previouslyFocusedElement.isConnected
        ) {
            previouslyFocusedElement.focus();
        }

        previouslyFocusedElement = null;
    },
);

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);

    if (props.show) {
        document.body.style.overflow = 'hidden';
        void nextTick().then(focusModal);
    }
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    document.body.style.overflow = '';

    if (
        previouslyFocusedElement instanceof HTMLElement &&
        previouslyFocusedElement.isConnected
    ) {
        previouslyFocusedElement.focus();
    }
});

const maxWidthClass = computed(() => {
    return {
        sm: 'sm:max-w-sm',
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
        '7xl': 'sm:max-w-7xl',
        screen: 'sm:max-w-[95vw]',
        content: 'max-w-[90vw] max-h-[90vh] overflow-y-auto',
    }[props.maxWidth];
});
const modalWidthClass = computed(() =>
    props.maxWidth === 'content' ? 'w-fit' : 'w-full',
);
</script>

<template>
    <Transition
        enter-active-class="ease-out duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="ease-in duration-150"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="show"
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
            role="presentation"
            scroll-region
        >
            <div class="fixed inset-0 z-0 bg-gray-950/50"></div>

            <div
                class="relative z-10 flex min-h-full items-start justify-center"
                @click="close"
            >
                <div
                    ref="modal"
                    role="dialog"
                    aria-modal="true"
                    tabindex="-1"
                    class="relative z-10 mb-6 transform overflow-hidden rounded-lg bg-white shadow-xl sm:mx-auto sm:mb-0"
                    :class="[modalWidthClass, maxWidthClass]"
                    @click.stop
                >
                    <slot />
                </div>
            </div>
        </div>
    </Transition>
</template>
