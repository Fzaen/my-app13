<script setup>
import { computed, onUnmounted, ref, watch } from "vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import Modal from "@/Components/Modal.vue";
import MemberDataTable from "@/Components/MemberDataTable.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

const STOCK_POINT_LOCATION = "STOCK POINT INDOGROSIR BANJARBARU";

const props = defineProps({
    memberSearch: {
        type: String,
        default: "",
    },
    member: {
        type: Object,
        default: null,
    },
    purchaseHistory: {
        type: Array,
        default: () => [],
    },
    visits: {
        type: Array,
        default: () => [],
    },
    message: {
        type: String,
        default: null,
    },
});

const page = usePage();
const searchText = ref(props.memberSearch);
const suggestions = ref([]);
const suggestionsVisible = ref(false);
const suggestionsLoading = ref(false);
const suggestionsError = ref("");
const showPopup = ref(false);
const activePanel = ref("");
const popupData = ref(null);
const popupLoading = ref(false);
const popupError = ref("");
const visibleSalesSeries = ref({ sales: true, margin: true });
let popupRequest = null;
let suggestionRequest = null;
let suggestionTimer = null;

const purchaseColumns = [
    { key: "purchase_date", label: "Tanggal", format: "date" },
    { key: "amount", label: "Rupiah", format: "currency", align: "right" },
    { key: "products", label: "Produk", format: "number", align: "right" },
    { key: "receipts", label: "Struk", format: "number", align: "right" },
];
const visitColumns = [
    { key: "surveyor", label: "Surveyor" },
    { key: "type", label: "Jenis" },
    { key: "status", label: "Status" },
    { key: "notes", label: "Keterangan" },
    { key: "visited_at", label: "Tgl. kunjungan", format: "datetime" },
    { key: "photo", label: "Foto" },
    { key: "location", label: "Lokasi" },
    { key: "created_at", label: "Tgl. input", format: "datetime" },
];
const panelConfigurations = {
    receipts: {
        title: "Daftar struk member",
        columns: [
            { key: "pickup_date", label: "Tgl. PB", format: "date" },
            { key: "order_number", label: "No. PB" },
            {
                key: "transaction_date",
                label: "Tgl. struk",
                format: "datetime",
            },
            { key: "transaction_code", label: "No. struk" },
            { key: "cashier_station", label: "Kassa" },
            { key: "cashier_id", label: "ID kasir" },
            { key: "gross", label: "Gross", format: "currency", align: "right" },
            { key: "receipt_export", label: "Detail" },
        ],
    },
    points: {
        title: "Riwayat MyPoint member",
        columns: [
            { key: "transaction_type", label: "Jenis transaksi" },
            { key: "transaction_code", label: "No. transaksi" },
            { key: "points", label: "Poin", format: "number", align: "right" },
            {
                key: "redeemed_points",
                label: "Redeem",
                format: "number",
                align: "right",
            },
            { key: "phone", label: "No. HP" },
            { key: "created_at", label: "Tanggal", format: "datetime" },
            { key: "status", label: "Status" },
        ],
    },
    sales: {
        title: "Penjualan member per bulan",
        columns: [
            { key: "month", label: "Bulan" },
            { key: "gross", label: "Gross", format: "currency", align: "right" },
            { key: "sales", label: "Sales", format: "currency", align: "right" },
            {
                key: "margin",
                label: "Margin",
                format: "currency",
                align: "right",
            },
            {
                key: "variants",
                label: "Varian produk",
                format: "number",
                align: "right",
            },
            {
                key: "receipts",
                label: "Struk",
                format: "number",
                align: "right",
            },
        ],
    },
};

const activeConfiguration = computed(
    () => panelConfigurations[activePanel.value] ?? null,
);
const popupRows = computed(() => {
    if (activePanel.value === "receipts") {
        return (popupData.value?.receipts ?? []).map((receipt) => ({
            ...receipt,
            receipt_export: "Export Excel",
        }));
    }

    if (activePanel.value === "points") {
        return popupData.value?.transactions ?? [];
    }

    if (activePanel.value === "sales") {
        return popupData.value?.sales ?? [];
    }

    return [];
});
const formatChartMoney = (value) =>
    new Intl.NumberFormat("id-ID", {
        notation: "compact",
        maximumFractionDigits: 1,
    }).format(Number(value) || 0);
const memberSalesChart = computed(() => {
    const rows = popupData.value?.sales ?? [];
    const width = 960;
    const height = 370;
    const plotLeft = 82;
    const plotRight = 870;
    const plotTop = 55;
    const plotBottom = 300;
    const plotHeight = plotBottom - plotTop;
    const domainFor = (values) => {
        const minimum = Math.min(0, ...values);
        const maximum = Math.max(0, ...values);
        const padding = Math.max(1, (maximum - minimum) * 0.1);

        return {
            minimum: minimum < 0 ? minimum - padding : 0,
            maximum: maximum > 0 ? maximum + padding : 1,
        };
    };
    const salesDomain = domainFor(rows.map((row) => Number(row.sales) || 0));
    const marginDomain = domainFor(rows.map((row) => Number(row.margin) || 0));
    const yFor = (value, domain) =>
        plotBottom -
        ((Number(value) - domain.minimum) /
            (domain.maximum - domain.minimum)) *
            plotHeight;
    const points = rows.map((row, index) => {
        const x =
            rows.length === 1
                ? (plotLeft + plotRight) / 2
                : plotLeft + (index * (plotRight - plotLeft)) / (rows.length - 1);

        return {
            month: row.month,
            x,
            sales: {
                x,
                y: yFor(Number(row.sales) || 0, salesDomain),
                value: Number(row.sales) || 0,
            },
            margin: {
                x,
                y: yFor(Number(row.margin) || 0, marginDomain),
                value: Number(row.margin) || 0,
            },
        };
    });
    const pathFor = (series) =>
        points
            .map(
                (point, index) =>
                    `${index === 0 ? "M" : "L"} ${point[series].x} ${point[series].y}`,
            )
            .join(" ");
    const salesPath = pathFor("sales");
    const firstPoint = points[0];
    const lastPoint = points[points.length - 1];
    const salesBaseline = yFor(0, salesDomain);
    const gridLines = Array.from({ length: 5 }, (_, index) => {
        const fraction = index / 4;
        const valueAt = (domain) =>
            domain.minimum +
            (domain.maximum - domain.minimum) * (1 - fraction);

        return {
            y: plotTop + plotHeight * fraction,
            sales: formatChartMoney(valueAt(salesDomain)),
            margin: formatChartMoney(valueAt(marginDomain)),
        };
    });

    return {
        width,
        height,
        plotLeft,
        plotRight,
        plotTop,
        plotBottom,
        gridLines,
        points,
        salesPath,
        salesBaseline,
        marginPath: pathFor("margin"),
        salesAreaPath: firstPoint
            ? `${salesPath} L ${lastPoint.sales.x} ${salesBaseline} L ${firstPoint.sales.x} ${salesBaseline} Z`
            : "",
    };
});
const hasSalesData = computed(() =>
    (popupData.value?.sales ?? []).some(
        (row) => (Number(row.sales) || 0) !== 0 || (Number(row.margin) || 0) !== 0,
    ),
);
const visitTableRows = computed(() =>
    props.visits.map((visit) => ({
        ...visit,
        location: hasVisitCoordinates(visit)
            ? `${visit.latitude}, ${visit.longitude}`
            : "",
    })),
);
const popupCoordinates = computed(() =>
    activePanel.value === "visit-map" && popupData.value?.visit
        ? getVisitCoordinates(popupData.value.visit)
        : null,
);
const mapEmbedUrl = computed(() => {
    if (!popupCoordinates.value) {
        return "";
    }

    const destination = `${popupCoordinates.value.latitude},${popupCoordinates.value.longitude}`;
    const query = new URLSearchParams({
        output: "embed",
        saddr: STOCK_POINT_LOCATION,
        daddr: destination,
        dirflg: "d",
    });

    return `https://maps.google.com/maps?${query}`;
});
const directMapUrl = computed(() => {
    if (!popupCoordinates.value) {
        return "";
    }

    const destination = `${popupCoordinates.value.latitude},${popupCoordinates.value.longitude}`;
    const query = new URLSearchParams({
        api: "1",
        origin: STOCK_POINT_LOCATION,
        destination,
        travelmode: "driving",
    });

    return `https://www.google.com/maps/dir/?${query}`;
});
const memberExportUrl = computed(() =>
    props.member
        ? `${route("info.member.export")}?member=${encodeURIComponent(props.member.member_code)}`
        : "",
);
const receiptExportUrl = (transactionCode) => {
    const query = new URLSearchParams({
        member: props.member.member_code,
        transaction: transactionCode,
    });

    return `${route("info.member.receipt-export")}?${query}`;
};

watch(
    () => props.memberSearch,
    (memberSearch) => {
        searchText.value = memberSearch;
        suggestions.value = [];
        suggestionsVisible.value = false;
    },
);

watch(searchText, (search) => {
    window.clearTimeout(suggestionTimer);
    suggestionRequest?.abort();
    suggestionsError.value = "";

    if (search.trim().length < 2 || search.trim() === props.memberSearch) {
        suggestions.value = [];
        suggestionsVisible.value = false;
        suggestionsLoading.value = false;

        return;
    }

    suggestionsVisible.value = true;
    suggestionTimer = window.setTimeout(() => {
        loadSuggestions(search.trim());
    }, 250);
});

const loadSuggestions = async (search) => {
    const request = new AbortController();
    suggestionRequest = request;
    suggestionsLoading.value = true;
    suggestionsError.value = "";
    const url = `${route("info.member.suggestions")}?${new URLSearchParams({ search })}`;

    try {
        const response = await fetch(url, {
            headers: { Accept: "application/json" },
            signal: request.signal,
        });

        if (!response.ok) {
            throw new Error("Member suggestion request failed.");
        }

        const data = await response.json();
        suggestions.value = data.suggestions ?? [];
    } catch (error) {
        if (error?.name !== "AbortError") {
            suggestionsError.value =
                "Saran member gagal dimuat. Silakan coba kembali.";
        }
    } finally {
        if (suggestionRequest === request) {
            suggestionsLoading.value = false;
        }
    }
};

const selectMember = (memberCode) => {
    suggestionsVisible.value = false;
    suggestions.value = [];
    searchText.value = memberCode;
    router.get(
        route("info.member"),
        { member: memberCode },
        { preserveScroll: true },
    );
};

const getVisitCoordinates = (visit) => {
    if (
        visit?.latitude === null ||
        visit?.latitude === undefined ||
        String(visit.latitude).trim() === "" ||
        visit?.longitude === null ||
        visit?.longitude === undefined ||
        String(visit.longitude).trim() === ""
    ) {
        return null;
    }

    const latitude = Number(visit.latitude);
    const longitude = Number(visit.longitude);

    if (
        !Number.isFinite(latitude) ||
        latitude < -90 ||
        latitude > 90 ||
        !Number.isFinite(longitude) ||
        longitude < -180 ||
        longitude > 180
    ) {
        return null;
    }

    return { latitude, longitude };
};
const hasVisitCoordinates = (visit) => getVisitCoordinates(visit) !== null;
const openVisitPopup = (panel, visit) => {
    popupRequest?.abort();
    popupRequest = null;
    activePanel.value = panel;
    popupData.value = { visit };
    popupError.value = "";
    popupLoading.value = false;
    showPopup.value = true;
};
const openVisitPhoto = (visit) => openVisitPopup("visit-photo", visit);
const openVisitMap = (visit) => openVisitPopup("visit-map", visit);

const submitSearch = () => {
    const memberCode = searchText.value.trim();

    if (memberCode !== "") {
        selectMember(memberCode);
    }
};

const openPopup = async (panel) => {
    popupRequest?.abort();
    activePanel.value = panel;
    popupData.value = null;
    popupError.value = "";
    popupLoading.value = true;
    showPopup.value = true;
    visibleSalesSeries.value = { sales: true, margin: true };

    const request = new AbortController();
    popupRequest = request;
    const url = `${route("info.member.popup", { panel })}?${new URLSearchParams({ member: props.member.member_code })}`;

    try {
        const response = await fetch(url, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            signal: request.signal,
        });

        if (!response.ok) {
            throw new Error(
                `${activeConfiguration.value?.title ?? "Detail member"} gagal dimuat (HTTP ${response.status}).`,
            );
        }

        const result = await response.json().catch(() => null);
        const rowsKey = panel === "points" ? "transactions" : panel;

        if (!Array.isArray(result?.[rowsKey])) {
            throw new Error("Respons server tidak sesuai. Silakan coba kembali.");
        }

        popupData.value = result;
    } catch (error) {
        if (error?.name !== "AbortError") {
            popupError.value =
                error instanceof Error
                    ? error.message
                    : "Detail member gagal dimuat. Silakan coba kembali.";
        }
    } finally {
        if (popupRequest === request) {
            popupLoading.value = false;
        }
    }
};

const closePopup = () => {
    showPopup.value = false;
    popupRequest?.abort();
    popupRequest = null;
    popupLoading.value = false;
    popupData.value = null;
};

const closeSuggestions = (event) => {
    if (event.currentTarget.contains(event.relatedTarget)) {
        return;
    }

    suggestionsVisible.value = false;
};

onUnmounted(() => {
    window.clearTimeout(suggestionTimer);
    suggestionRequest?.abort();
    popupRequest?.abort();
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Detail Member" />

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-[1600px] space-y-6">
                <section
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"
                >
                    <div
                        class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div>
                            <h1
                                class="text-2xl font-bold text-gray-900 dark:text-gray-100"
                            >
                                Detail Member
                            </h1>
                            <p
                                class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                            >
                                Cari kode atau nama member pada database login
                                aktif.
                            </p>
                        </div>
                        <p
                            class="text-xs font-medium text-gray-500 dark:text-gray-400"
                        >
                            Database: {{ page.props.selectedDatabase || "—" }}
                        </p>
                    </div>

                    <form
                        class="flex flex-col gap-3 sm:flex-row"
                        @submit.prevent="submitSearch"
                    >
                        <div
                            class="relative min-w-0 flex-1"
                            @focusout="closeSuggestions"
                        >
                            <label
                                for="member-search"
                                class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300"
                            >
                                Kode / nama member
                            </label>
                            <input
                                id="member-search"
                                v-model="searchText"
                                type="search"
                                autocomplete="off"
                                placeholder="Contoh: kode atau nama member"
                                class="min-h-11 w-full rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm text-gray-900 outline-none transition focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/30 dark:border-gray-600 dark:bg-gray-950 dark:text-white"
                                @focus="suggestionsVisible = suggestions.length > 0"
                                @keydown.escape="suggestionsVisible = false"
                            />

                            <div
                                v-if="suggestionsVisible"
                                class="absolute inset-x-0 top-full z-30 mt-1 max-h-40 touch-pan-y overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-xl sm:max-h-72 dark:border-gray-700 dark:bg-gray-900"
                            >
                                <p
                                    v-if="suggestionsLoading"
                                    class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Mencari member...
                                </p>
                                <p
                                    v-else-if="suggestionsError"
                                    class="px-4 py-3 text-sm text-rose-700 dark:text-rose-300"
                                    role="alert"
                                >
                                    {{ suggestionsError }}
                                </p>
                                <p
                                    v-else-if="suggestions.length === 0"
                                    class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Tidak ada member yang cocok.
                                </p>
                                <button
                                    v-for="suggestion in suggestions"
                                    :key="suggestion.member_code"
                                    type="button"
                                    class="flex w-full flex-col gap-0.5 border-b border-gray-100 px-4 py-3 text-left last:border-0 hover:bg-cyan-50 focus:bg-cyan-50 focus:outline-none dark:border-gray-800 dark:hover:bg-gray-800 dark:focus:bg-gray-800"
                                    @click="
                                        selectMember(suggestion.member_code)
                                    "
                                >
                                    <span
                                        class="min-w-0 whitespace-normal break-words font-bold text-cyan-800 dark:text-cyan-200"
                                    >
                                        {{ suggestion.member_code }}
                                    </span>
                                    <span
                                        class="min-w-0 whitespace-normal break-words text-sm text-gray-700 dark:text-gray-300"
                                    >
                                        {{ suggestion.member_name || "—" }}
                                    </span>
                                    <span
                                        class="min-w-0 whitespace-normal break-words text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{ suggestion.phone || "—" }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center self-end rounded-xl bg-cyan-700 px-5 py-2 text-sm font-bold text-white transition hover:bg-cyan-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900"
                        >
                            Cari member
                        </button>
                    </form>

                    <p
                        v-if="message"
                        class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                        role="status"
                    >
                        {{ message }}
                    </p>
                </section>

                <template v-if="member">
                    <div class="grid items-start gap-6 lg:grid-cols-2">
                    <section
                        class="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"
                    >
                        <div
                            class="mb-5 flex flex-col gap-3 border-b border-gray-200 pb-4 dark:border-gray-700 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div>
                                <p
                                    class="text-xs font-bold uppercase tracking-wide text-cyan-700 dark:text-cyan-300"
                                >
                                    {{ member.branch || "Cabang" }}
                                </p>
                                <h2
                                    class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.member_code }} /
                                    {{ member.member_name || "—" }}
                                </h2>
                                <p
                                    class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                                >
                                    {{ member.member_type }} ·
                                    {{ member.status }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a
                                    :href="memberExportUrl"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                >
                                    Export Excel
                                </a>
                                <button
                                    type="button"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-cyan-300 px-4 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                                    @click="openPopup('receipts')"
                                >
                                    View Struk
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-cyan-300 px-4 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                                    @click="openPopup('sales')"
                                >
                                    Grafik Sales
                                </button>
                            </div>
                        </div>

                        <dl
                            class="grid gap-x-6 gap-y-4 sm:grid-cols-2"
                        >
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Tanggal registrasi
                                </dt>
                                <dd
                                    class="mt-1 text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.registered_at || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Kota
                                </dt>
                                <dd
                                    class="mt-1 text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.city || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    No. HP
                                </dt>
                                <dd
                                    class="mt-1 text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.phone || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Alamat
                                </dt>
                                <dd
                                    class="mt-1 text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.address || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Outlet / suboutlet
                                </dt>
                                <dd
                                    class="mt-1 text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.outlet || "—" }} /
                                    {{ member.suboutlet || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Segment
                                </dt>
                                <dd
                                    class="mt-1 text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.segment || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Email
                                </dt>
                                <dd
                                    class="mt-1 break-all text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ member.email || "—" }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400"
                                >
                                    MyPoint
                                </dt>
                                <dd class="mt-1">
                                    <button
                                        type="button"
                                        class="font-bold text-cyan-800 underline decoration-dotted underline-offset-2 hover:text-cyan-600 dark:text-cyan-200"
                                        @click="openPopup('points')"
                                    >
                                        {{
                                            Number(
                                                member.points?.balance ?? 0,
                                            ).toLocaleString("id-ID")
                                        }}
                                        poin · lihat detail
                                    </button>
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <MemberDataTable
                        class="min-w-0"
                        title="5 Transaksi Terakhir"
                        :rows="purchaseHistory"
                        :columns="purchaseColumns"
                        default-sort-column="purchase_date"
                        default-sort-direction="desc"
                        empty-message="Belum ada riwayat belanja."
                    />
                    </div>

                    <MemberDataTable
                        title="10 Kunjungan Terakhir"
                        :rows="visitTableRows"
                        :columns="visitColumns"
                        default-sort-column="visited_at"
                        default-sort-direction="desc"
                        empty-message="Belum ada kunjungan surveyor."
                    >
                        <template #cell-photo="{ row }">
                            <button
                                v-if="row.photo_url"
                                type="button"
                                class="font-semibold text-cyan-800 underline decoration-dotted underline-offset-2 hover:text-cyan-600 dark:text-cyan-200"
                                @click="openVisitPhoto(row)"
                            >
                                {{ row.photo || "Lihat foto" }}
                            </button>
                            <span
                                v-else
                                class="text-gray-500 dark:text-gray-400"
                            >
                                {{ row.photo ? "Foto tidak ditemukan" : "—" }}
                            </span>
                        </template>
                        <template #cell-location="{ row }">
                            <button
                                v-if="hasVisitCoordinates(row)"
                                type="button"
                                class="font-semibold text-rose-700 underline decoration-dotted underline-offset-2 hover:text-rose-600 dark:text-rose-300"
                                @click="openVisitMap(row)"
                            >
                                Buka peta
                            </button>
                            <span
                                v-else
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Tidak ada lokasi
                            </span>
                        </template>
                    </MemberDataTable>
                </template>
            </div>
        </div>

        <Modal
            :show="showPopup"
            max-width="7xl"
            @close="closePopup"
        >
            <div
                class="space-y-5 bg-white p-4 dark:bg-gray-900 sm:p-6"
            >
                <div
                    class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700"
                >
                    <div>
                        <h2
                            class="text-lg font-bold text-gray-900 dark:text-gray-100"
                        >
                            {{
                                activePanel === "visit-photo"
                                    ? "Foto kunjungan surveyor"
                                    : activePanel === "visit-map"
                                      ? "Lokasi kunjungan surveyor"
                                      : activeConfiguration?.title ||
                                        "Detail member"
                            }}
                        </h2>
                        <p
                            class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                        >
                            {{ member?.member_code }} /
                            {{ member?.member_name }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                        aria-label="Tutup popup"
                        @click="closePopup"
                    >
                        ×
                    </button>
                </div>

                <p
                    v-if="popupLoading"
                    class="py-8 text-center text-sm text-gray-500 dark:text-gray-400"
                    role="status"
                >
                    Memuat detail member...
                </p>
                <p
                    v-else-if="popupError"
                    class="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-950/40 dark:text-rose-300"
                    role="alert"
                >
                    {{ popupError }}
                </p>
                <template v-else-if="popupData">
                    <div
                        v-if="activePanel === 'visit-photo'"
                        class="space-y-4"
                    >
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="popupData.visit.photo_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-cyan-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-cyan-800"
                            >
                                Buka foto di tab baru
                            </a>
                            <a
                                :href="popupData.visit.photo_url"
                                :download="popupData.visit.photo"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-cyan-300 px-4 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                            >
                                Unduh foto
                            </a>
                        </div>
                        <img
                            :src="popupData.visit.photo_url"
                            :alt="`Foto kunjungan surveyor ${popupData.visit.surveyor || ''}`"
                            class="mx-auto max-h-[70vh] max-w-full rounded-xl object-contain"
                        />
                    </div>

                    <div
                        v-else-if="activePanel === 'visit-map'"
                        class="space-y-4"
                    >
                        <div
                            v-if="popupCoordinates"
                            class="space-y-3"
                        >
                            <div
                                class="space-y-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800"
                            >
                                <h3
                                    class="font-bold text-gray-900 dark:text-gray-100"
                                >
                                    Lokasi Member / Survei:
                                    {{ popupData.visit.surveyor || "Surveyor" }}
                                </h3>
                                <div
                                    class="grid gap-2 text-sm text-gray-700 dark:text-gray-300 sm:grid-cols-2"
                                >
                                    <p>
                                        <span class="font-semibold">Dari:</span>
                                        {{ STOCK_POINT_LOCATION }}
                                    </p>
                                    <p>
                                        <span class="font-semibold">
                                            Tujuan (Pin Merah):
                                        </span>
                                        {{ popupCoordinates.latitude }},
                                        {{ popupCoordinates.longitude }}
                                    </p>
                                </div>
                                <a
                                    :href="directMapUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-rose-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-rose-800"
                                >
                                    Buka Petunjuk Arah Lengkap di Google Maps
                                </a>
                            </div>
                            <iframe
                                :src="mapEmbedUrl"
                                title="Rute dari Stock Point Indogrosir Banjarbaru ke lokasi member"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                class="h-[60vh] min-h-80 w-full rounded-xl border-0"
                            ></iframe>
                        </div>
                        <p
                            v-else
                            class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                            role="status"
                        >
                            Koordinat kunjungan tidak valid.
                        </p>
                    </div>

                    <div
                        v-else-if="activePanel === 'points'"
                        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            v-for="item in [
                                { label: 'Poin perolehan', key: 'earned' },
                                { label: 'Perolehan gagal', key: 'failed' },
                                { label: 'Penukaran', key: 'redeemed' },
                                { label: 'Poin redeem', key: 'redeemed_points' },
                            ]"
                            :key="item.key"
                            class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800"
                        >
                            <p
                                class="text-xs font-semibold text-gray-500 dark:text-gray-400"
                            >
                                {{ item.label }}
                            </p>
                            <p
                                class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100"
                            >
                                {{
                                    Number(
                                        popupData.summary?.[item.key] ?? 0,
                                    ).toLocaleString("id-ID")
                                }}
                            </p>
                        </div>
                        <div
                            class="rounded-xl border border-cyan-200 bg-cyan-50 p-4 dark:border-cyan-900 dark:bg-cyan-950/40"
                        >
                            <p
                                class="text-xs font-semibold text-cyan-800 dark:text-cyan-200"
                            >
                                Sisa poin
                            </p>
                            <p
                                class="mt-1 text-lg font-bold text-cyan-900 dark:text-cyan-100"
                            >
                                {{
                                    Number(
                                        popupData.summary?.balance ?? 0,
                                    ).toLocaleString("id-ID")
                                }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="activePanel === 'sales'"
                        class="space-y-4"
                    >
                        <section
                            v-if="hasSalesData"
                            class="overflow-hidden rounded-xl border border-gray-700 bg-gray-950 p-3 sm:p-4"
                            aria-label="Grafik penjualan bulanan member"
                        >
                            <div
                                class="mb-3 flex flex-wrap items-center justify-between gap-3"
                            >
                                <h3 class="font-bold text-amber-300">
                                    SALES PER BULAN MEMBER
                                </h3>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        :aria-pressed="visibleSalesSeries.sales"
                                        class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                                        :class="
                                            visibleSalesSeries.sales
                                                ? 'border-emerald-500 text-emerald-300'
                                                : 'border-gray-700 text-gray-500'
                                        "
                                        @click="
                                            visibleSalesSeries.sales =
                                                !visibleSalesSeries.sales
                                        "
                                    >
                                        <span class="size-2 rounded-full bg-emerald-400"></span>
                                        Sales
                                    </button>
                                    <button
                                        type="button"
                                        :aria-pressed="visibleSalesSeries.margin"
                                        class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                                        :class="
                                            visibleSalesSeries.margin
                                                ? 'border-amber-500 text-amber-300'
                                                : 'border-gray-700 text-gray-500'
                                        "
                                        @click="
                                            visibleSalesSeries.margin =
                                                !visibleSalesSeries.margin
                                        "
                                    >
                                        <span class="size-2 rounded-full bg-amber-400"></span>
                                        Margin
                                    </button>
                                </div>
                            </div>
                            <svg
                                :viewBox="`0 0 ${memberSalesChart.width} ${memberSalesChart.height}`"
                                class="block h-auto w-full"
                                role="img"
                                aria-label="Grafik sales dan margin member per bulan"
                            >
                                <title>
                                    Grafik sales dan margin member
                                </title>
                                <defs>
                                    <linearGradient
                                        id="member-sales-area-gradient"
                                        x1="0"
                                        y1="0"
                                        x2="0"
                                        y2="1"
                                    >
                                        <stop
                                            offset="0%"
                                            stop-color="#22c55e"
                                            stop-opacity="0.32"
                                        />
                                        <stop
                                            offset="100%"
                                            stop-color="#22c55e"
                                            stop-opacity="0.02"
                                        />
                                    </linearGradient>
                                </defs>
                                <g
                                    v-for="(line, index) in memberSalesChart.gridLines"
                                    :key="`member-sales-grid-${index}`"
                                >
                                    <line
                                        :x1="memberSalesChart.plotLeft"
                                        :x2="memberSalesChart.plotRight"
                                        :y1="line.y"
                                        :y2="line.y"
                                        stroke="#374151"
                                        stroke-dasharray="3 5"
                                    />
                                    <text
                                        v-if="visibleSalesSeries.sales"
                                        :x="memberSalesChart.plotLeft - 8"
                                        :y="line.y + 4"
                                        fill="#4ade80"
                                        text-anchor="end"
                                        font-size="10"
                                    >
                                        {{ line.sales }}
                                    </text>
                                    <text
                                        v-if="visibleSalesSeries.margin"
                                        :x="memberSalesChart.plotRight + 8"
                                        :y="line.y + 4"
                                        fill="#fbbf24"
                                        text-anchor="start"
                                        font-size="9"
                                    >
                                        {{ line.margin }}
                                    </text>
                                </g>
                                <path
                                    v-if="visibleSalesSeries.sales"
                                    :d="memberSalesChart.salesAreaPath"
                                    fill="url(#member-sales-area-gradient)"
                                />
                                <path
                                    v-if="visibleSalesSeries.sales"
                                    :d="memberSalesChart.salesPath"
                                    fill="none"
                                    stroke="#4ade80"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <path
                                    v-if="visibleSalesSeries.margin"
                                    :d="memberSalesChart.marginPath"
                                    fill="none"
                                    stroke="#fbbf24"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <g
                                    v-for="point in memberSalesChart.points"
                                    :key="point.month"
                                >
                                    <circle
                                        v-if="visibleSalesSeries.sales"
                                        :cx="point.sales.x"
                                        :cy="point.sales.y"
                                        r="4"
                                        fill="#4ade80"
                                        stroke="#111827"
                                        stroke-width="2"
                                    >
                                        <title>
                                            {{ point.month }} · Sales:
                                            {{
                                                point.sales.value.toLocaleString(
                                                    "id-ID",
                                                )
                                            }}
                                        </title>
                                    </circle>
                                    <circle
                                        v-if="visibleSalesSeries.margin"
                                        :cx="point.margin.x"
                                        :cy="point.margin.y"
                                        r="4"
                                        fill="#fbbf24"
                                        stroke="#111827"
                                        stroke-width="2"
                                    >
                                        <title>
                                            {{ point.month }} · Margin:
                                            {{
                                                point.margin.value.toLocaleString(
                                                    "id-ID",
                                                )
                                            }}
                                        </title>
                                    </circle>
                                    <text
                                        :x="point.x"
                                        :y="memberSalesChart.height - 18"
                                        fill="#d1d5db"
                                        text-anchor="middle"
                                        font-size="10"
                                    >
                                        {{ point.month }}
                                    </text>
                                </g>
                            </svg>
                        </section>
                        <p
                            v-else
                            class="rounded-lg bg-gray-50 px-4 py-8 text-center text-sm text-gray-500 dark:bg-gray-800 dark:text-gray-400"
                            role="status"
                        >
                            Belum ada data sales dan margin selama 12 bulan terakhir.
                        </p>
                    </div>

                    <MemberDataTable
                        v-if="activeConfiguration"
                        :title="activeConfiguration.title"
                        :rows="popupRows"
                        :columns="activeConfiguration.columns"
                        :default-sort-column="
                            activePanel === 'sales'
                                ? 'month'
                                : activePanel === 'points'
                                  ? 'created_at'
                                  : 'transaction_date'
                        "
                        default-sort-direction="desc"
                        empty-message="Tidak ada data untuk ditampilkan."
                    >
                        <template #cell-receipt_export="{ row }">
                            <a
                                v-if="row.transaction_code"
                                :href="receiptExportUrl(row.transaction_code)"
                                class="font-semibold text-cyan-800 underline decoration-dotted underline-offset-2 hover:text-cyan-600 dark:text-cyan-200"
                            >
                                Export Excel
                            </a>
                            <span
                                v-else
                                class="text-gray-500 dark:text-gray-400"
                            >
                                —
                            </span>
                        </template>
                    </MemberDataTable>
                </template>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
