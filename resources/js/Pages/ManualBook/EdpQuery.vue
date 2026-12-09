<script setup>
import { computed, ref } from "vue";
import { Head } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { copyTextToClipboard } from "@/clipboard";

const queries = [
    {
        id: "struk",
        title: "struk",
        sql: `COUNT(DISTINCT (
    TO_CHAR(trjd_transactiondate, 'yyyymmdd')
    || trjd_cashierstation
    || trjd_create_by
    || trjd_transactionno
    || trjd_transactiontype
)) AS struk`,
    },
    {
        id: "viewsales-hpp",
        title: "hpp",
        sql: `round(
    CASE
        WHEN prd_unit = 'KG'
            THEN ((trjd_baseprice / prd_frac) * trjd_quantity)
        ELSE (trjd_baseprice * trjd_quantity)
    END
    * CASE WHEN trjd_transactiontype = 'R' THEN -1 ELSE 1 END,
    0
) AS hpp`,
    },
    {
        id: "viewsales-gross",
        title: "gross",
        sql: `ROUND(
    CASE
        WHEN TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT
        ELSE TRJD_NOMINALAMT * -1
    END,
    0
) AS gross`,
    },
    {
        id: "viewsales-net",
        title: "net",
        sql: `ROUND(
    CASE
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            AND TRJD_TRANSACTIONDATE::DATE >= '01-APR-22'
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT
                ELSE TRJD_NOMINALAMT
            END
        WHEN TRJD_TRANSACTIONTYPE = 'R'
            AND TRJD_TRANSACTIONDATE::DATE >= '01-APR-22'
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT
                ELSE TRJD_NOMINALAMT
            END * -1
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            AND TRJD_TRANSACTIONDATE::DATE < '01-APR-22'
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT
                ELSE TRJD_NOMINALAMT
            END
        WHEN TRJD_TRANSACTIONTYPE = 'R'
            AND TRJD_TRANSACTIONDATE::DATE < '01-APR-22'
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN TRJD_NOMINALAMT
                ELSE TRJD_NOMINALAMT
            END * -1
        ELSE 0
    END,
    2
) AS nett`,
    },
    {
        id: "viewsales-margin",
        title: "margin",
        sql: `ROUND(
    CASE
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            AND TRJD_TRANSACTIONDATE::DATE >= TO_DATE('010422', 'DDMMYY')
            THEN (
                CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END
                - CASE
                    WHEN TRJD_PRDCD IN (
                        SELECT PRD_PRDCD
                        FROM TBMASTER_PRODMAST
                        WHERE PRD_UNIT = 'KG'
                    )
                        THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                    ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                END
            )
        WHEN TRJD_TRANSACTIONTYPE = 'R'
            AND TRJD_TRANSACTIONDATE::DATE >= TO_DATE('010422', 'DDMMYY')
            THEN (
                CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END
                - CASE
                    WHEN TRJD_PRDCD IN (
                        SELECT PRD_PRDCD
                        FROM TBMASTER_PRODMAST
                        WHERE PRD_UNIT = 'KG'
                    )
                        THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                    ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                END
            ) * -1
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            AND TRJD_TRANSACTIONDATE::DATE < TO_DATE('010422', 'DDMMYY')
            THEN (
                CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END
                - CASE
                    WHEN TRJD_PRDCD IN (
                        SELECT PRD_PRDCD
                        FROM TBMASTER_PRODMAST
                        WHERE PRD_UNIT = 'KG'
                    )
                        THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                    ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                END
            )
        WHEN TRJD_TRANSACTIONTYPE = 'R'
            AND TRJD_TRANSACTIONDATE::DATE < TO_DATE('010422', 'DDMMYY')
            THEN (
                CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END
                - CASE
                    WHEN TRJD_PRDCD IN (
                        SELECT PRD_PRDCD
                        FROM TBMASTER_PRODMAST
                        WHERE PRD_UNIT = 'KG'
                    )
                        THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                    ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                END
            ) * -1
        ELSE 0
    END,
    2
) AS margin`,
    },
    {
        id: "viewsales-qty",
        title: "qty",
        sql: `round(
    CASE
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            THEN CASE
                WHEN TRJD_PRDCD IN (
                    SELECT PRD_PRDCD
                    FROM TBMASTER_PRODMAST
                    WHERE PRD_UNIT = 'KG'
                )
                    THEN TRJD_QUANTITY / 1000
                ELSE TRJD_QUANTITY * (
                    SELECT PRD_FRAC
                    FROM TBMASTER_PRODMAST
                    WHERE TRJD_PRDCD = PRD_PRDCD
                )
            END
        ELSE CASE
            WHEN TRJD_PRDCD IN (
                SELECT PRD_PRDCD
                FROM TBMASTER_PRODMAST
                WHERE PRD_UNIT = 'KG'
            )
                THEN TRJD_QUANTITY / 1000
            ELSE TRJD_QUANTITY * (
                SELECT PRD_FRAC
                FROM TBMASTER_PRODMAST
                WHERE TRJD_PRDCD = PRD_PRDCD
            )
        END * -1
    END,
    2
) AS qty`,
    },
    {
        id: "viewsales-ppn",
        title: "ppn",
        sql: `ROUND(
    CASE
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            AND TRJD_TRANSACTIONDATE::DATE >= TO_DATE('010422', 'DDMMYY')
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((TRJD_NOMINALAMT / 11.1 * 10) * 0.11)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((((TRJD_NOMINALAMT * 0.11) + TRJD_NOMINALAMT) / 1.11) * 0.11)
                ELSE 0
            END
        WHEN TRJD_TRANSACTIONTYPE = 'S'
            AND TRJD_TRANSACTIONDATE::DATE < TO_DATE('010422', 'DDMMYY')
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((TRJD_NOMINALAMT / 11 * 10) * 0.1)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((((TRJD_NOMINALAMT * 0.1) + TRJD_NOMINALAMT) / 1.1) * 0.1)
                ELSE 0
            END
        WHEN TRJD_TRANSACTIONTYPE = 'R'
            AND TRJD_TRANSACTIONDATE::DATE >= TO_DATE('010422', 'DDMMYY')
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((TRJD_NOMINALAMT / 11.1 * 10) * 0.11)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((((TRJD_NOMINALAMT * 0.11) + TRJD_NOMINALAMT) / 1.11) * 0.11)
                ELSE 0
            END * -1
        WHEN TRJD_TRANSACTIONTYPE = 'R'
            AND TRJD_TRANSACTIONDATE::DATE < TO_DATE('010422', 'DDMMYY')
            THEN CASE
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((TRJD_NOMINALAMT / 11 * 10) * 0.1)
                WHEN TRJD_FLAGTAX2 = 'Y'
                    AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                    THEN ((((TRJD_NOMINALAMT * 0.1) + TRJD_NOMINALAMT) / 1.1) * 0.1)
                ELSE 0
            END * -1
        ELSE 0
    END
) AS ppn`,
    },
    {
        id: "viewsales-bebasppn",
        title: "bebasppn",
        sql: `round(
    NVL(
        CASE
            WHEN kfp_statuspajak = 'BEBAS PPN' THEN trjd_nominalamt * 0.11
            ELSE 0
        END
        * CASE WHEN trjd_transactiontype = 'R' THEN -1 ELSE 1 END,
        0
    )
) bebasppn`,
    },
    {
        id: "prodmix",
        title: "prodmix",
        sql: `COUNT(DISTINCT (SUBSTR(trjd_prdcd, 1, 6) || 0)) AS prodmix`,
    },
    {
        id: "sales",
        title: "sales",
        sql: `SELECT
    trjd_cus_kodemember,
    COUNT(DISTINCT trjd_transactiondate::date) AS kunjungan,
    COUNT(DISTINCT (
        TO_CHAR(trjd_transactiondate, 'yyyymmdd')
        || trjd_cashierstation
        || trjd_create_by
        || trjd_transactionno
        || trjd_transactiontype
    )) AS struk,
    COUNT(DISTINCT (SUBSTR(trjd_prdcd, 1, 6) || 0)) AS prodmix,
    SUM(ROUND(
        CASE
            WHEN TRJD_TRANSACTIONTYPE = 'S' THEN TRJD_NOMINALAMT
            ELSE TRJD_NOMINALAMT * -1
        END,
        0
    )) AS gross,
    SUM(ROUND(
        CASE
            WHEN TRJD_TRANSACTIONTYPE = 'S'
                AND TRJD_TRANSACTIONDATE::DATE >= '01-APR-22'
                THEN CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END
            WHEN TRJD_TRANSACTIONTYPE = 'R'
                AND TRJD_TRANSACTIONDATE::DATE >= '01-APR-22'
                THEN CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END * -1
            WHEN TRJD_TRANSACTIONTYPE = 'S'
                AND TRJD_TRANSACTIONDATE::DATE < '01-APR-22'
                THEN CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END
            WHEN TRJD_TRANSACTIONTYPE = 'R'
                AND TRJD_TRANSACTIONDATE::DATE < '01-APR-22'
                THEN CASE
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                    WHEN TRJD_FLAGTAX2 = 'Y'
                        AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                        THEN TRJD_NOMINALAMT
                    ELSE TRJD_NOMINALAMT
                END * -1
            ELSE 0
        END,
        2
    )) AS nett,
    SUM(ROUND(
        CASE
            WHEN TRJD_TRANSACTIONTYPE = 'S'
                AND TRJD_TRANSACTIONDATE::DATE >= TO_DATE('010422', 'DDMMYY')
                THEN (
                    CASE
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT
                        ELSE TRJD_NOMINALAMT
                    END
                    - CASE
                        WHEN TRJD_PRDCD IN (
                            SELECT PRD_PRDCD
                            FROM TBMASTER_PRODMAST
                            WHERE PRD_UNIT = 'KG'
                        )
                            THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                        ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                    END
                )
            WHEN TRJD_TRANSACTIONTYPE = 'R'
                AND TRJD_TRANSACTIONDATE::DATE >= TO_DATE('010422', 'DDMMYY')
                THEN (
                    CASE
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT / (1 + 11 / 100.0)
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT
                        ELSE TRJD_NOMINALAMT
                    END
                    - CASE
                        WHEN TRJD_PRDCD IN (
                            SELECT PRD_PRDCD
                            FROM TBMASTER_PRODMAST
                            WHERE PRD_UNIT = 'KG'
                        )
                            THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                        ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                    END
                ) * -1
            WHEN TRJD_TRANSACTIONTYPE = 'S'
                AND TRJD_TRANSACTIONDATE::DATE < TO_DATE('010422', 'DDMMYY')
                THEN (
                    CASE
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT
                        ELSE TRJD_NOMINALAMT
                    END
                    - CASE
                        WHEN TRJD_PRDCD IN (
                            SELECT PRD_PRDCD
                            FROM TBMASTER_PRODMAST
                            WHERE PRD_UNIT = 'KG'
                        )
                            THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                        ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                    END
                )
            WHEN TRJD_TRANSACTIONTYPE = 'R'
                AND TRJD_TRANSACTIONDATE::DATE < TO_DATE('010422', 'DDMMYY')
                THEN (
                    CASE
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY NOT IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT / (1 + 10 / 100.0)
                        WHEN TRJD_FLAGTAX2 = 'Y'
                            AND TRJD_CREATE_BY IN ('IDM', 'RT1', 'ID1', 'ID2')
                            THEN TRJD_NOMINALAMT
                        ELSE TRJD_NOMINALAMT
                    END
                    - CASE
                        WHEN TRJD_PRDCD IN (
                            SELECT PRD_PRDCD
                            FROM TBMASTER_PRODMAST
                            WHERE PRD_UNIT = 'KG'
                        )
                            THEN TRJD_QUANTITY * TRJD_BASEPRICE / 1000
                        ELSE TRJD_QUANTITY * TRJD_BASEPRICE
                    END
                ) * -1
            ELSE 0
        END,
        2
    )) AS margin,
    SUM(ROUND(
        CASE
            WHEN TRJD_TRANSACTIONTYPE = 'S'
                THEN CASE
                    WHEN TRJD_PRDCD IN (
                        SELECT PRD_PRDCD
                        FROM TBMASTER_PRODMAST
                        WHERE PRD_UNIT = 'KG'
                    )
                        THEN TRJD_QUANTITY / 1000
                    ELSE TRJD_QUANTITY * (
                        SELECT PRD_FRAC
                        FROM TBMASTER_PRODMAST
                        WHERE TRJD_PRDCD = PRD_PRDCD
                    )
                END
            ELSE (
                CASE
                    WHEN TRJD_PRDCD IN (
                        SELECT PRD_PRDCD
                        FROM TBMASTER_PRODMAST
                        WHERE PRD_UNIT = 'KG'
                    )
                        THEN TRJD_QUANTITY / 1000
                    ELSE TRJD_QUANTITY * (
                        SELECT PRD_FRAC
                        FROM TBMASTER_PRODMAST
                        WHERE TRJD_PRDCD = PRD_PRDCD
                    )
                END
            ) * -1
        END,
        2
    )) AS qty
FROM tbtr_jualdetail
WHERE trjd_transactiondate::date BETWEEN '2026-10-01' AND '2026-12-31'
GROUP BY trjd_cus_kodemember`,
    },
];

const copyState = ref({
    queryId: "",
    type: "",
    message: "",
});
const searchQuery = ref("");
const filteredQueries = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase("id-ID");

    if (!query) {
        return queries;
    }

    return queries.filter((item) =>
        `${item.title} ${item.sql}`
            .toLocaleLowerCase("id-ID")
            .includes(query),
    );
});

const copyQuery = async (query) => {
    try {
        await copyTextToClipboard(query.sql);
        copyState.value = {
            queryId: query.id,
            type: "success",
            message: `${query.title} berhasil disalin.`,
        };
    } catch {
        copyState.value = {
            queryId: query.id,
            type: "error",
            message: "Query gagal disalin. Periksa izin clipboard lalu coba kembali.",
        };
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Manual Book · EDP · Query" />

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
            <nav
                aria-label="Breadcrumb"
                class="text-sm text-gray-500 dark:text-gray-400"
            >
                <span>Manual Book</span>
                <span class="px-2">/</span>
                <span>EDP</span>
                <span class="px-2">/</span>
                <span class="font-semibold text-indigo-700 dark:text-cyan-300">
                    Query
                </span>
            </nav>

            <header
                class="rounded-2xl bg-gradient-to-r from-indigo-800 via-indigo-700 to-cyan-700 p-6 text-white shadow-lg sm:p-8"
            >
                <p
                    class="text-sm font-semibold uppercase tracking-wider text-cyan-100"
                >
                    Manual Book · EDP
                </p>
                <h1 class="mt-2 text-3xl font-bold">Query</h1>
                <p class="mt-3 max-w-3xl text-sm leading-6 text-indigo-50 sm:text-base">
                    Cari berdasarkan judul atau isi SQL. Klik judul untuk
                    membuka query, lalu pilih Salin Query.
                </p>
            </header>

            <section
                aria-label="Cari query EDP"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
            >
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Cari query
                    </span>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari judul atau isi SQL..."
                        class="min-h-11 w-full rounded-xl border border-gray-300 bg-white px-4 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                </label>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400" aria-live="polite">
                    Menampilkan {{ filteredQueries.length }} dari
                    {{ queries.length }} query
                </p>
            </section>

            <section
                aria-label="Daftar query EDP"
                class="grid gap-4 md:grid-cols-2"
            >
                <details
                    v-for="query in filteredQueries"
                    :key="query.id"
                    class="group overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:border-indigo-300 hover:shadow-md dark:border-gray-700 dark:bg-gray-900 dark:hover:border-cyan-700"
                >
                    <summary
                        class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500"
                    >
                        <h2 class="font-semibold text-gray-900 dark:text-white">
                            {{ query.title }}
                        </h2>
                        <span
                            aria-hidden="true"
                            class="text-lg text-indigo-700 transition-transform group-open:rotate-180 dark:text-cyan-300"
                        >
                            ⌄
                        </span>
                    </summary>

                    <div class="space-y-3 border-t border-gray-200 p-4 dark:border-gray-700">
                        <div class="flex items-center justify-between gap-3">
                            <span
                                class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400"
                            >
                                SQL
                            </span>
                            <button
                                type="button"
                                class="inline-flex min-h-9 items-center justify-center gap-2 rounded-lg bg-indigo-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:bg-cyan-700 dark:hover:bg-cyan-600"
                                @click="copyQuery(query)"
                            >
                                {{
                                    copyState.queryId === query.id &&
                                    copyState.type === "success"
                                        ? "Tersalin"
                                        : "Salin Query"
                                }}
                            </button>
                        </div>

                        <pre
                            class="max-h-[28rem] overflow-auto rounded-xl bg-gray-950 p-4 text-xs leading-5 text-emerald-100 sm:text-sm"
                        ><code>{{ query.sql }}</code></pre>

                        <p
                            v-if="copyState.queryId === query.id"
                            class="text-sm"
                            :class="
                                copyState.type === 'success'
                                    ? 'text-emerald-700 dark:text-emerald-300'
                                    : 'text-rose-700 dark:text-rose-300'
                            "
                            :role="
                                copyState.type === 'success'
                                    ? 'status'
                                    : 'alert'
                            "
                        >
                            {{ copyState.message }}
                        </p>
                    </div>
                </details>
                <p
                    v-if="filteredQueries.length === 0"
                    class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 md:col-span-2"
                >
                    Tidak ada query yang cocok dengan pencarian.
                </p>
            </section>
        </main>
    </AuthenticatedLayout>
</template>
