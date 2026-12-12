<script setup>
import { computed, onUnmounted, reactive, ref, watch } from "vue";
import { Head, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { copyTextToClipboard } from "@/clipboard";
import { filterAndSortTableRows } from "@/tableUtils";

const props = defineProps({
    codes: {
        type: Array,
        default: () => [],
    },
    promoDescriptions: {
        type: Array,
        default: () => [],
    },
    recipients: {
        type: Array,
        default: () => [],
    },
    registeredMembers: {
        type: Array,
        default: () => [],
    },
    promoDetails: {
        type: Array,
        default: () => [],
    },
});

const allTabs = [
    {
        id: "descriptions",
        label: "Keterangan Promo",
        rows: props.promoDescriptions,
    },
    {
        id: "recipients",
        label: "Member Sudah Mendapat",
        rows: props.recipients,
    },
    {
        id: "registered",
        label: "List Member Terdaftar",
        rows: props.registeredMembers,
    },
    {
        id: "details",
        label: "Detail Promo",
        rows: props.promoDetails,
    },
];

const tabs = allTabs.filter((tab) => tab.rows.length > 0);
const activeTab = ref(tabs[0]?.id ?? "");
const searchInput = ref(props.codes.join(", "));
const tableSearch = ref("");
const promotionSearch = ref("");
const promotionSuggestions = ref([]);
const promotionSuggestionsVisible = ref(false);
const promotionSuggestionsLoading = ref(false);
const promotionSuggestionsError = ref("");
const activePromotionSuggestionIndex = ref(-1);
const copyingTable = ref(false);
const copyMessage = ref("");
const copyMessageType = ref("success");
const sortStates = reactive({
    descriptions: { column: "", direction: "asc" },
    recipients: { column: "", direction: "asc" },
    registered: { column: "", direction: "asc" },
    details: { column: "", direction: "asc" },
});
const mobileFieldsByTab = {
    descriptions: [
        { key: "promotion_type", label: "Jenis" },
        { key: "promo_code", label: "Kode" },
        { key: "promo_name", label: "Nama Promo" },
        { key: "start_date", label: "Mulai" },
        { key: "end_date", label: "Selesai" },
        { key: "mechanism", label: "Mekanisme" },
        { key: "value", label: "Nilai / Hadiah", numeric: true },
        { key: "minimum", label: "Minimum", numeric: true },
        { key: "created_by", label: "Dibuat Oleh" },
    ],
    recipients: [
        { key: "promotion_type", label: "Jenis" },
        { key: "member_code", label: "Member" },
        { key: "member_name", label: "Nama" },
        { key: "promo_code", label: "Kode Promo" },
        { key: "receipt_number", label: "No. Transaksi" },
        { key: "purchase_number", label: "No. PB" },
        { key: "transaction_date", label: "Tanggal" },
        { key: "reward", label: "Hadiah" },
        { key: "reward_value", label: "Nilai", numeric: true },
        { key: "created_by", label: "Kasir" },
    ],
    registered: [
        { key: "promotion_type", label: "Jenis" },
        { key: "status", label: "Status" },
        { key: "member_code", label: "Member" },
        { key: "member_name", label: "Nama" },
        { key: "promo_code", label: "Kode Promo" },
        { key: "used_date", label: "Tgl Gunakan" },
    ],
    details: [
        { key: "promotion_type", label: "Jenis" },
        { key: "plu", label: "PLU" },
        { key: "description", label: "Deskripsi" },
        { key: "value", label: "Nilai", numeric: true },
        { key: "multiplier", label: "Kelipatan" },
        { key: "minimum", label: "Minimum", numeric: true },
        { key: "maximum", label: "Maksimum", numeric: true },
        {
            key: "maximum_per_member",
            label: "Maks. Member / Hari",
            numeric: true,
        },
        { key: "allocation", label: "Alokasi", numeric: true },
        { key: "promo_code", label: "Kode Promo" },
    ],
};
let promotionSuggestionTimer = null;
let promotionSuggestionRequest = null;

watch(
    () => props.codes,
    (codes) => {
        searchInput.value = codes.join(", ");
    },
);

const activeRows = computed(() => {
    const tab = tabs.find((item) => item.id === activeTab.value);

    return filterAndSortTableRows(
        tab?.rows ?? [],
        tableSearch.value,
        sortStates[activeTab.value],
    );
});

const activeMobileFields = computed(
    () => mobileFieldsByTab[activeTab.value] ?? [],
);
const activeSortState = computed(
    () => sortStates[activeTab.value] ?? { column: "", direction: "asc" },
);

const toggleSort = (column) => {
    const state = sortStates[activeTab.value];

    if (!state) {
        return;
    }

    state.direction =
        state.column === column && state.direction === "asc" ? "desc" : "asc";
    state.column = column;
};

const setMobileSortColumn = (event) => {
    const state = sortStates[activeTab.value];

    if (state) {
        state.column = event.target.value;
    }
};

const toggleMobileSortDirection = () => {
    if (activeSortState.value.column) {
        toggleSort(activeSortState.value.column);
    }
};

const sortIcon = (column) => {
    const state = sortStates[activeTab.value];

    if (state?.column !== column) {
        return "↕";
    }

    return state.direction === "asc" ? "↑" : "↓";
};

const sortAria = (column) => {
    const state = sortStates[activeTab.value];

    if (state?.column !== column) {
        return "none";
    }

    return state.direction === "asc" ? "ascending" : "descending";
};

const copyActiveTable = async () => {
    const panel = document.getElementById(`promo-panel-${activeTab.value}`);
    const table = panel?.querySelector("table");

    if (!table) {
        copyMessage.value = "Tabel aktif tidak ditemukan.";
        copyMessageType.value = "error";

        return;
    }

    const rows = Array.from(table.querySelectorAll("tr")).map((row) =>
        Array.from(row.querySelectorAll("th, td"))
            .map((cell) =>
                (cell.textContent ?? "")
                    .replace(/\s+/g, " ")
                    .trim(),
            )
            .join("\t"),
    );

    copyingTable.value = true;

    try {
        await copyTextToClipboard(rows.join("\n"));
        copyMessage.value = `${new Intl.NumberFormat("id-ID").format(Math.max(rows.length - 1, 0))} baris tabel berhasil disalin.`;
        copyMessageType.value = "success";
    } catch {
        copyMessage.value =
            "Tidak dapat menyalin tabel. Periksa izin clipboard browser.";
        copyMessageType.value = "error";
    } finally {
        copyingTable.value = false;
    }
};

const loadPromotionSuggestions = async (search) => {
    promotionSuggestionRequest?.abort();

    const request = new AbortController();
    promotionSuggestionRequest = request;
    promotionSuggestionsLoading.value = true;
    promotionSuggestionsError.value = "";

    try {
        const response = await fetch(
            route("info.promo.suggestions", { search }),
            {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                signal: request.signal,
            },
        );
        const result = await response.json();

        if (!response.ok) {
            throw new Error(
                result.message ?? "Saran promo tidak dapat dimuat.",
            );
        }

        if (!Array.isArray(result.suggestions)) {
            throw new Error("Format saran promo tidak valid.");
        }

        if (promotionSuggestionRequest === request) {
            promotionSuggestions.value = result.suggestions;
        }
    } catch (error) {
        if (error.name !== "AbortError") {
            promotionSuggestionsError.value =
                error instanceof Error
                    ? error.message
                    : "Terjadi kesalahan saat mencari promo.";
        }
    } finally {
        if (promotionSuggestionRequest === request) {
            promotionSuggestionsLoading.value = false;
            promotionSuggestionRequest = null;
        }
    }
};

const onPromotionSearchInput = () => {
    clearTimeout(promotionSuggestionTimer);
    promotionSuggestionRequest?.abort();
    activePromotionSuggestionIndex.value = -1;
    promotionSuggestionsError.value = "";
    promotionSuggestions.value = [];

    const search = promotionSearch.value.trim();

    if (search.length < 2) {
        promotionSuggestions.value = [];
        promotionSuggestionsVisible.value = false;
        promotionSuggestionsLoading.value = false;

        return;
    }

    promotionSuggestionsVisible.value = true;
    promotionSuggestionsLoading.value = true;
    promotionSuggestionTimer = setTimeout(() => {
        void loadPromotionSuggestions(search);
    }, 250);
};

const onPromotionSearchFocus = () => {
    if (promotionSearch.value.trim().length >= 2) {
        promotionSuggestionsVisible.value = true;
    }
};

const closePromotionSuggestions = (event) => {
    if (event.currentTarget.contains(event.relatedTarget)) {
        return;
    }

    promotionSuggestionsVisible.value = false;
};

const selectPromotionSuggestion = (suggestion) => {
    clearTimeout(promotionSuggestionTimer);
    promotionSuggestionRequest?.abort();
    promotionSuggestionRequest = null;
    promotionSuggestionsLoading.value = false;
    promotionSuggestionsError.value = "";
    promotionSuggestionsVisible.value = false;
    promotionSuggestions.value = [];
    activePromotionSuggestionIndex.value = -1;
    promotionSearch.value = "";

    const selectedCodes = searchInput.value
        .split(/[,;\s]+/)
        .map((code) => code.trim().toUpperCase())
        .filter(Boolean);
    const promoCode = String(suggestion.promo_code).trim().toUpperCase();

    if (!selectedCodes.includes(promoCode)) {
        selectedCodes.push(promoCode);
    }

    searchInput.value = selectedCodes.join(", ");
    router.get(
        route("info.promo"),
        { kode: searchInput.value },
        { preserveScroll: true },
    );
};

const onPromotionSearchKeydown = (event) => {
    if (event.key === "Escape") {
        promotionSuggestionsVisible.value = false;

        return;
    }

    if (
        event.key === "ArrowDown" &&
        promotionSuggestions.value.length > 0
    ) {
        event.preventDefault();
        promotionSuggestionsVisible.value = true;
        activePromotionSuggestionIndex.value = Math.min(
            activePromotionSuggestionIndex.value + 1,
            promotionSuggestions.value.length - 1,
        );

        return;
    }

    if (
        event.key === "ArrowUp" &&
        promotionSuggestions.value.length > 0
    ) {
        event.preventDefault();
        activePromotionSuggestionIndex.value = Math.max(
            activePromotionSuggestionIndex.value - 1,
            0,
        );

        return;
    }

    if (
        event.key === "Enter" &&
        promotionSuggestionsVisible.value &&
        activePromotionSuggestionIndex.value >= 0
    ) {
        event.preventDefault();
        selectPromotionSuggestion(
            promotionSuggestions.value[activePromotionSuggestionIndex.value],
        );
    }
};

onUnmounted(() => {
    clearTimeout(promotionSuggestionTimer);
    promotionSuggestionRequest?.abort();
});

const formatNumber = (value) => {
    if (value === null || value === undefined || value === "") {
        return "—";
    }

    const number = Number(value);

    return Number.isFinite(number)
        ? new Intl.NumberFormat("id-ID", {
              maximumFractionDigits: 2,
          }).format(number)
        : "—";
};

const mobileFieldValue = (row, field) => {
    const value = row[field.key];

    if (value === null || value === undefined || value === "") {
        return "—";
    }

    return field.numeric ? formatNumber(value) : value;
};

const promotionClass = (type) => {
    return type === "GIFT"
        ? "border-violet-200 bg-violet-100 text-violet-800 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-200"
        : "border-cyan-200 bg-cyan-100 text-cyan-800 dark:border-cyan-900 dark:bg-cyan-950 dark:text-cyan-200";
};
</script>

<template>
    <Head title="Info - Detail Promo" />

    <AuthenticatedLayout>
        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-[1800px] space-y-6">
                <form
                    method="get"
                    :action="route('info.promo')"
                    class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 lg:flex-row lg:items-start"
                >
                    <div
                        class="relative min-w-0 flex-1"
                        @focusout="closePromotionSuggestions"
                    >
                        <label
                            for="promotion-search"
                            class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300"
                        >
                            CARI KODE / NAMA PROMO
                        </label>
                        <input
                            id="promotion-search"
                            v-model="promotionSearch"
                            type="text"
                            maxlength="80"
                            autocomplete="off"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-controls="promotion-search-suggestions"
                            :aria-expanded="promotionSuggestionsVisible"
                            :aria-activedescendant="
                                activePromotionSuggestionIndex >= 0
                                    ? `promotion-search-option-${activePromotionSuggestionIndex}`
                                    : undefined
                            "
                            placeholder="Ketik kode atau nama promo"
                            class="promo-search-input"
                            @input="onPromotionSearchInput"
                            @focus="onPromotionSearchFocus"
                            @keydown="onPromotionSearchKeydown"
                        />
                        <ul
                            v-if="promotionSuggestionsVisible"
                            id="promotion-search-suggestions"
                            class="absolute inset-x-0 top-full z-30 mt-1 max-h-40 touch-pan-y overflow-y-auto rounded-xl border border-cyan-300 bg-white shadow-xl sm:max-h-72 dark:border-cyan-800 dark:bg-gray-900"
                            role="listbox"
                        >
                            <li
                                v-if="promotionSuggestionsLoading"
                                class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400"
                                role="status"
                            >
                                Mencari kode atau nama promo...
                            </li>
                            <li
                                v-else-if="promotionSuggestionsError"
                                class="px-3 py-2 text-sm text-rose-700 dark:text-rose-300"
                                role="alert"
                            >
                                {{ promotionSuggestionsError }}
                            </li>
                            <li
                                v-else-if="promotionSuggestions.length === 0"
                                class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400"
                            >
                                Tidak ada promo yang cocok.
                            </li>
                            <template v-else>
                                <li
                                    v-for="(suggestion, index) in promotionSuggestions"
                                    :id="`promotion-search-option-${index}`"
                                    :key="`${suggestion.promotion_type}-${suggestion.promo_code}`"
                                    role="option"
                                    :aria-selected="
                                        activePromotionSuggestionIndex === index
                                    "
                                >
                                    <button
                                        type="button"
                                        class="flex w-full items-start gap-3 px-3 py-2 text-left text-sm hover:bg-cyan-50 focus:bg-cyan-50 focus:outline-none dark:hover:bg-gray-800 dark:focus:bg-gray-800"
                                        :class="
                                            activePromotionSuggestionIndex === index
                                                ? 'bg-cyan-50 dark:bg-gray-800'
                                                : ''
                                        "
                                        @mouseenter="
                                            activePromotionSuggestionIndex = index
                                        "
                                        @click="
                                            selectPromotionSuggestion(suggestion)
                                        "
                                    >
                                        <span
                                            class="mt-0.5 inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                            :class="
                                                promotionClass(
                                                    suggestion.promotion_type,
                                                )
                                            "
                                        >
                                            {{ suggestion.promotion_type }}
                                        </span>
                                        <span class="min-w-0 flex-1 whitespace-normal break-words">
                                            <span class="block font-bold text-cyan-800 dark:text-cyan-200">
                                                {{ suggestion.promo_code }}
                                            </span>
                                            <span class="block whitespace-normal break-words text-xs text-gray-600 dark:text-gray-300">
                                                {{ suggestion.promo_name }}
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Pilih hasil untuk langsung menampilkan promo.
                        </p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <label
                            for="promotion-codes"
                            class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300"
                        >
                            KODE PROMO YANG DIPILIH
                        </label>
                        <input
                            id="promotion-codes"
                            v-model="searchInput"
                            name="kode"
                            type="text"
                            maxlength="500"
                            placeholder="Contoh: CBWG5, GCI04"
                            class="promo-search-input"
                        />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Bisa isi beberapa kode, pisahkan dengan koma.
                        </p>
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-xl bg-cyan-700 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-cyan-900/10 transition hover:bg-cyan-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 lg:mt-5 lg:w-auto"
                    >
                        Cari Promo
                    </button>
                </form>

                <section
                    v-if="tabs.length > 0"
                    class="space-y-5 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between"
                    >
                        <div
                            class="promo-tab-list flex w-full max-w-full gap-2 overflow-x-auto rounded-2xl border border-cyan-200/70 bg-gray-50 p-2 dark:border-cyan-900/70 dark:bg-gray-950 xl:w-fit xl:shrink-0"
                            role="tablist"
                            aria-label="Jenis data promo"
                        >
                            <button
                                v-for="tab in tabs"
                                :id="`promo-tab-${tab.id}`"
                                :key="tab.id"
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === tab.id"
                                :aria-controls="`promo-panel-${tab.id}`"
                                class="inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-gray-600 hover:text-cyan-800 dark:text-gray-300 dark:hover:text-cyan-200"
                                :class="activeTab === tab.id ? 'promo-tab-active text-cyan-800 dark:text-cyan-200' : ''"
                                @click="activeTab = tab.id"
                            >
                                {{ tab.label }}
                                <span class="rounded-full bg-gray-200 px-2 py-0.5 text-xs font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    {{ tab.rows.length }}
                                </span>
                            </button>
                        </div>
                        <div class="flex w-full flex-wrap items-center gap-2 xl:w-auto xl:flex-nowrap xl:justify-end">
                            <input
                                v-model="tableSearch"
                                type="search"
                                aria-label="Cari pada tabel aktif"
                                placeholder="Cari di tab ini..."
                                class="min-h-10 w-full rounded-xl border border-cyan-400 bg-white px-3 py-2 text-sm text-gray-900 shadow-[0_0_10px_rgba(34,211,238,0.2)] outline-none transition placeholder:text-gray-400 focus:border-cyan-300 focus:ring-2 focus:ring-cyan-400/40 dark:bg-gray-950 dark:text-white sm:flex-1 xl:w-44 xl:flex-none"
                            />
                            <button
                                type="button"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center whitespace-nowrap rounded-xl border border-cyan-300 px-4 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                                :disabled="copyingTable"
                                @click="copyActiveTable"
                            >
                                {{ copyingTable ? "Menyalin..." : "Salin seluruh tabel" }}
                            </button>
                            <a
                                :href="
                                    route('info.promo.export', {
                                        tab: activeTab,
                                        kode: props.codes.join(','),
                                    })
                                "
                                class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900"
                            >
                                Export Excel
                            </a>
                        </div>
                    </div>
                    <p
                        v-if="copyMessage"
                        class="text-sm"
                        :class="
                            copyMessageType === 'success'
                                ? 'text-emerald-700 dark:text-emerald-300'
                                : 'text-rose-700 dark:text-rose-300'
                        "
                        role="status"
                        aria-live="polite"
                    >
                        {{ copyMessage }}
                    </p>

                    <div class="flex gap-2 xl:hidden">
                        <label class="min-w-0 flex-1">
                            <span class="sr-only">Urutkan hasil promo</span>
                            <select
                                :value="activeSortState.column"
                                class="min-h-10 w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                @change="setMobileSortColumn"
                            >
                                <option value="">Urutkan berdasarkan...</option>
                                <option
                                    v-for="field in activeMobileFields"
                                    :key="field.key"
                                    :value="field.key"
                                >
                                    {{ field.label }}
                                </option>
                            </select>
                        </label>
                        <button
                            type="button"
                            class="min-h-10 shrink-0 rounded-xl border border-cyan-300 px-3 py-2 text-sm font-semibold text-cyan-800 disabled:cursor-not-allowed disabled:opacity-50 dark:border-cyan-800 dark:text-cyan-200"
                            :disabled="!activeSortState.column"
                            :aria-label="
                                activeSortState.direction === 'asc'
                                    ? 'Urutan naik. Ubah ke urutan turun'
                                    : 'Urutan turun. Ubah ke urutan naik'
                            "
                            @click="toggleMobileSortDirection"
                        >
                            {{ activeSortState.direction === "asc" ? "Naik ↑" : "Turun ↓" }}
                        </button>
                    </div>

                    <section
                        v-show="activeTab === 'descriptions'"
                        id="promo-panel-descriptions"
                        role="tabpanel"
                        aria-labelledby="promo-tab-descriptions"
                        class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"
                    >
                        <div class="space-y-3 p-3 xl:hidden">
                            <article
                                v-for="(row, index) in activeRows"
                                :key="`${activeTab}-${index}`"
                                class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900"
                            >
                                <dl class="grid gap-3 sm:grid-cols-2">
                                    <div
                                        v-for="field in activeMobileFields"
                                        :key="field.key"
                                        class="min-w-0"
                                    >
                                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                            {{ field.label }}
                                        </dt>
                                        <dd class="mt-1 whitespace-normal break-words text-sm text-gray-900 dark:text-gray-100">
                                            {{ mobileFieldValue(row, field) }}
                                        </dd>
                                    </div>
                                </dl>
                            </article>
                            <p
                                v-if="activeRows.length === 0"
                                class="text-sm text-gray-500 dark:text-gray-400"
                            >
                                Tidak ada data yang cocok.
                            </p>
                        </div>
                        <div class="hidden overflow-x-auto xl:block">
                            <table class="w-full min-w-[1100px] text-sm">
                                <thead class="bg-cyan-50 text-left text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['promotion_type', 'Jenis'],
                                                ['promo_code', 'Kode'],
                                                ['promo_name', 'Nama Promo'],
                                                ['start_date', 'Mulai'],
                                                ['end_date', 'Selesai'],
                                                ['mechanism', 'Mekanisme'],
                                                ['value', 'Nilai / Hadiah'],
                                                ['minimum', 'Minimum'],
                                                ['created_by', 'Dibuat Oleh'],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none px-4 py-3"
                                            :aria-sort="sortAria(column[0])"
                                            tabindex="0"
                                            @click="toggleSort(column[0])"
                                            @keydown.enter.prevent="toggleSort(column[0])"
                                            @keydown.space.prevent="toggleSort(column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon(column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, index) in activeRows"
                                        :key="`${row.promo_code}-${index}`"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold" :class="promotionClass(row.promotion_type)">
                                                {{ row.promotion_type }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-bold text-cyan-700 dark:text-cyan-300">{{ row.promo_code }}</td>
                                        <td class="max-w-40 whitespace-normal break-words px-4 py-3">{{ row.promo_name }}</td>
                                        <td class="px-4 py-3">{{ row.start_date }}</td>
                                        <td class="px-4 py-3">{{ row.end_date }}</td>
                                        <td
                                            class="w-[24rem] min-w-[14rem] max-w-[24rem] whitespace-normal break-words px-4 py-3 text-[10px] leading-4"
                                            :title="row.mechanism || ''"
                                        >
                                            {{ row.mechanism || "—" }}
                                        </td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.value) }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.minimum) }}</td>
                                        <td class="px-4 py-3">{{ row.created_by || "—" }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section
                        v-show="activeTab === 'recipients'"
                        id="promo-panel-recipients"
                        role="tabpanel"
                        aria-labelledby="promo-tab-recipients"
                        class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"
                    >
                        <div class="space-y-3 p-3 xl:hidden">
                            <article
                                v-for="(row, index) in activeRows"
                                :key="`${activeTab}-${index}`"
                                class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900"
                            >
                                <dl class="grid gap-3 sm:grid-cols-2">
                                    <div
                                        v-for="field in activeMobileFields"
                                        :key="field.key"
                                        class="min-w-0"
                                    >
                                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                            {{ field.label }}
                                        </dt>
                                        <dd class="mt-1 whitespace-normal break-words text-sm text-gray-900 dark:text-gray-100">
                                            {{ mobileFieldValue(row, field) }}
                                        </dd>
                                    </div>
                                </dl>
                            </article>
                            <p
                                v-if="activeRows.length === 0"
                                class="text-sm text-gray-500 dark:text-gray-400"
                            >
                                Tidak ada data yang cocok.
                            </p>
                        </div>
                        <div class="hidden overflow-x-auto xl:block">
                            <table class="w-full min-w-[1250px] text-sm">
                                <thead class="bg-cyan-50 text-left text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['promotion_type', 'Jenis'],
                                                ['member_code', 'Member'],
                                                ['member_name', 'Nama'],
                                                ['promo_code', 'Kode Promo'],
                                                ['receipt_number', 'No. Transaksi'],
                                                ['purchase_number', 'No. PB'],
                                                ['transaction_date', 'Tanggal'],
                                                ['reward', 'Hadiah'],
                                                ['reward_value', 'Nilai'],
                                                ['created_by', 'Kasir'],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none px-4 py-3"
                                            :class="column[0] === 'reward_value' ? 'text-right' : ''"
                                            :aria-sort="sortAria(column[0])"
                                            tabindex="0"
                                            @click="toggleSort(column[0])"
                                            @keydown.enter.prevent="toggleSort(column[0])"
                                            @keydown.space.prevent="toggleSort(column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon(column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, index) in activeRows"
                                        :key="`${row.member_code}-${row.receipt_number}-${index}`"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold" :class="promotionClass(row.promotion_type)">
                                                {{ row.promotion_type }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-semibold">{{ row.member_code }}</td>
                                        <td class="max-w-40 whitespace-normal break-words px-4 py-3">{{ row.member_name || "—" }}</td>
                                        <td class="px-4 py-3">{{ row.promo_code }}</td>
                                        <td class="px-4 py-3">{{ row.receipt_number }}</td>
                                        <td class="px-4 py-3">{{ row.purchase_number || "—" }}</td>
                                        <td class="px-4 py-3">{{ row.transaction_date }}</td>
                                        <td class="max-w-40 whitespace-normal break-words px-4 py-3">{{ row.reward }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.reward_value) }}</td>
                                        <td class="px-4 py-3">{{ row.created_by || "—" }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section
                        v-show="activeTab === 'registered'"
                        id="promo-panel-registered"
                        role="tabpanel"
                        aria-labelledby="promo-tab-registered"
                        class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"
                    >
                        <div class="space-y-3 p-3 xl:hidden">
                            <article
                                v-for="(row, index) in activeRows"
                                :key="`${activeTab}-${index}`"
                                class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900"
                            >
                                <dl class="grid gap-3 sm:grid-cols-2">
                                    <div
                                        v-for="field in activeMobileFields"
                                        :key="field.key"
                                        class="min-w-0"
                                    >
                                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                            {{ field.label }}
                                        </dt>
                                        <dd class="mt-1 whitespace-normal break-words text-sm text-gray-900 dark:text-gray-100">
                                            {{ mobileFieldValue(row, field) }}
                                        </dd>
                                    </div>
                                </dl>
                            </article>
                            <p
                                v-if="activeRows.length === 0"
                                class="text-sm text-gray-500 dark:text-gray-400"
                            >
                                Tidak ada data yang cocok.
                            </p>
                        </div>
                        <div class="hidden overflow-x-auto xl:block">
                            <table class="w-full min-w-[900px] text-sm">
                                <thead class="bg-cyan-50 text-left text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['promotion_type', 'Jenis'],
                                                ['status', 'Status'],
                                                ['member_code', 'Member'],
                                                ['member_name', 'Nama'],
                                                ['promo_code', 'Kode Promo'],
                                                ['used_date', 'Tgl Gunakan'],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none px-4 py-3"
                                            :aria-sort="sortAria(column[0])"
                                            tabindex="0"
                                            @click="toggleSort(column[0])"
                                            @keydown.enter.prevent="toggleSort(column[0])"
                                            @keydown.space.prevent="toggleSort(column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon(column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, index) in activeRows"
                                        :key="`${row.member_code}-${row.promo_code}-${index}`"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold" :class="promotionClass(row.promotion_type)">
                                                {{ row.promotion_type }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                                                {{ row.status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-semibold">{{ row.member_code }}</td>
                                        <td class="max-w-40 whitespace-normal break-words px-4 py-3">{{ row.member_name || "—" }}</td>
                                        <td class="px-4 py-3">{{ row.promo_code }}</td>
                                        <td class="px-4 py-3">
                                            <span
                                                v-if="row.used_date"
                                                class="font-bold text-emerald-500 dark:text-emerald-300"
                                            >
                                                {{ row.used_date }}
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex h-6 w-6 items-center justify-center rounded-full border border-rose-400 bg-rose-950/60 font-black text-rose-300 shadow-[0_0_10px_rgba(244,63,94,0.9)]"
                                                aria-label="Belum menggunakan promo"
                                                title="Belum menggunakan promo"
                                            >
                                                X
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section
                        v-show="activeTab === 'details'"
                        id="promo-panel-details"
                        role="tabpanel"
                        aria-labelledby="promo-tab-details"
                        class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"
                    >
                        <div class="space-y-3 p-3 xl:hidden">
                            <article
                                v-for="(row, index) in activeRows"
                                :key="`${activeTab}-${index}`"
                                class="rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900"
                            >
                                <dl class="grid gap-3 sm:grid-cols-2">
                                    <div
                                        v-for="field in activeMobileFields"
                                        :key="field.key"
                                        class="min-w-0"
                                    >
                                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                            {{ field.label }}
                                        </dt>
                                        <dd class="mt-1 whitespace-normal break-words text-sm text-gray-900 dark:text-gray-100">
                                            {{ mobileFieldValue(row, field) }}
                                        </dd>
                                    </div>
                                </dl>
                            </article>
                            <p
                                v-if="activeRows.length === 0"
                                class="text-sm text-gray-500 dark:text-gray-400"
                            >
                                Tidak ada data yang cocok.
                            </p>
                        </div>
                        <div class="hidden overflow-x-auto xl:block">
                            <table class="w-full min-w-[1150px] text-sm">
                                <thead class="bg-cyan-50 text-left text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['promotion_type', 'Jenis'],
                                                ['plu', 'PLU'],
                                                ['description', 'Deskripsi'],
                                                ['value', 'Nilai'],
                                                ['multiplier', 'Kelipatan'],
                                                ['minimum', 'Minimum'],
                                                ['maximum', 'Maksimum'],
                                                ['maximum_per_member', 'Maks. Member / Hari'],
                                                ['allocation', 'Alokasi'],
                                                ['promo_code', 'Kode Promo'],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none px-4 py-3"
                                            :class="['value', 'minimum', 'maximum', 'maximum_per_member', 'allocation'].includes(column[0]) ? 'text-right' : ''"
                                            :aria-sort="sortAria(column[0])"
                                            tabindex="0"
                                            @click="toggleSort(column[0])"
                                            @keydown.enter.prevent="toggleSort(column[0])"
                                            @keydown.space.prevent="toggleSort(column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon(column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, index) in activeRows"
                                        :key="`${row.promo_code}-${row.plu}-${index}`"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold" :class="promotionClass(row.promotion_type)">
                                                {{ row.promotion_type }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-semibold">{{ row.plu }}</td>
                                        <td class="max-w-48 whitespace-normal break-words px-4 py-3">{{ row.description || "—" }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.value) }}</td>
                                        <td class="px-4 py-3">{{ row.multiplier || "—" }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.minimum) }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.maximum) }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.maximum_per_member) }}</td>
                                        <td class="px-4 py-3 text-right">{{ formatNumber(row.allocation) }}</td>
                                        <td class="px-4 py-3">{{ row.promo_code }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </section>

                <section
                    v-else
                    class="rounded-2xl border border-dashed border-gray-300 px-6 py-16 text-center dark:border-gray-700"
                >
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-cyan-100 text-cyan-700 dark:bg-cyan-950 dark:text-cyan-300">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-lg font-bold text-gray-900 dark:text-white">
                        {{ props.codes.length ? "Data promo tidak ditemukan" : "Masukkan kode promo" }}
                    </h2>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ props.codes.length ? "Periksa kembali kode promo atau pisahkan beberapa kode dengan koma." : "Kode dapat dipisahkan dengan koma, contoh CBNF2,GBI95." }}
                    </p>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
