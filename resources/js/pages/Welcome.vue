<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Label = 'negative' | 'mixed' | 'positive';
type Sentiment = { label: Label; score: number; source: 'keyword' | 'llm' };
type Comment = {
    id: number;
    body: string;
    created_at: string | null;
    sentiment: Sentiment | null;
};

const props = defineProps<{ comments: Comment[] }>();
const comments = ref(props.comments);
const activeFilter = ref<'all' | Label>('all');
const search = ref('');
const scoring = ref<number[]>([]);
const notice = ref('');
const error = ref('');

const totals = computed(() => ({
    all: comments.value.length,
    positive: comments.value.filter(
        (comment) => comment.sentiment?.label === 'positive',
    ).length,
    mixed: comments.value.filter(
        (comment) => comment.sentiment?.label === 'mixed',
    ).length,
    negative: comments.value.filter(
        (comment) => comment.sentiment?.label === 'negative',
    ).length,
    unscored: comments.value.filter((comment) => !comment.sentiment).length,
}));

const filteredComments = computed(() =>
    comments.value.filter((comment) => {
        const matchesFilter =
            activeFilter.value === 'all' ||
            comment.sentiment?.label === activeFilter.value;
        const matchesSearch = comment.body
            .toLowerCase()
            .includes(search.value.toLowerCase().trim());

        return matchesFilter && matchesSearch;
    }),
);

const sentimentSummary = computed(() => [
    { label: 'Positive', value: totals.value.positive, color: 'bg-[#45a58a]' },
    { label: 'Mixed', value: totals.value.mixed, color: 'bg-[#e7a94b]' },
    { label: 'Negative', value: totals.value.negative, color: 'bg-[#db7468]' },
]);

function csrfToken(): string {
    return (
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? ''
    );
}

async function scoreComment(comment: Comment): Promise<void> {
    if (scoring.value.includes(comment.id)) return;

    scoring.value = [...scoring.value, comment.id];
    notice.value = '';
    error.value = '';

    try {
        const response = await fetch(`/comments/${comment.id}/score`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });

        if (!response.ok)
            throw new Error(
                'The comment could not be scored. Please try again.',
            );

        const result = (await response.json()) as { sentiment: Sentiment };
        comments.value = comments.value.map((item) =>
            item.id === comment.id
                ? { ...item, sentiment: result.sentiment }
                : item,
        );
        notice.value = 'Comment scored successfully.';
    } catch (caught) {
        error.value =
            caught instanceof Error
                ? caught.message
                : 'Something went wrong. Please try again.';
    } finally {
        scoring.value = scoring.value.filter((id) => id !== comment.id);
    }
}

async function scoreAll(): Promise<void> {
    for (const comment of comments.value.filter((item) => !item.sentiment)) {
        await scoreComment(comment);
    }
}

function formattedDate(date: string | null): string {
    if (!date) return 'Just now';

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
    }).format(new Date(date));
}

function scorePercent(score: number): string {
    return `${Math.round(Math.abs(score) * 100)}%`;
}
</script>

<template>
    <Head title="Sentiment Desk">
        <meta
            name="description"
            content="A human-readable sentiment triage desk for Harbor Desk customer comments."
        />
    </Head>

    <div class="min-h-screen bg-[#f5f6f4] text-[#1d2b27]">
        <aside
            class="fixed inset-y-0 left-0 z-10 hidden w-[248px] flex-col border-r border-[#e7eae6] bg-white px-5 py-6 lg:flex"
        >
            <a
                href="/"
                class="flex items-center gap-3 px-1"
                aria-label="Sentiment Desk home"
            >
                <span
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#174b3e] text-white shadow-sm"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        class="h-5 w-5"
                        aria-hidden="true"
                    >
                        <path
                            d="M4 13.5h3.3l2-6 3.2 10 2.1-6H20"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </span>
                <span>
                    <span
                        class="block text-[15px] font-semibold tracking-[-0.03em]"
                        >sentiment desk</span
                    >
                    <span
                        class="mt-0.5 block text-[11px] tracking-wide text-[#89948e]"
                        >HARBOR DESK</span
                    >
                </span>
            </a>

            <div
                class="mt-11 px-2 text-[10px] font-semibold tracking-[0.14em] text-[#a0aaa4] uppercase"
            >
                Workspace
            </div>
            <nav class="mt-3 space-y-1" aria-label="Main navigation">
                <a
                    href="#comments"
                    class="flex items-center gap-3 rounded-lg bg-[#edf4f1] px-3 py-2.5 text-[13px] font-semibold text-[#174b3e]"
                >
                    <svg
                        viewBox="0 0 20 20"
                        fill="none"
                        class="h-[17px] w-[17px]"
                        aria-hidden="true"
                    >
                        <path
                            d="M3.5 5.25h13M3.5 10h13m-13 4.75h8"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                        />
                    </svg>
                    Comment inbox
                    <span
                        class="ml-auto rounded-full bg-white px-2 py-0.5 text-[10px] font-semibold text-[#557469]"
                        >{{ totals.all }}</span
                    >
                </a>
                <a
                    href="#scoring-guide"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#77827c] transition hover:bg-[#f6f8f6] hover:text-[#29443a]"
                >
                    <svg
                        viewBox="0 0 20 20"
                        fill="none"
                        class="h-[17px] w-[17px]"
                        aria-hidden="true"
                    >
                        <path
                            d="M10 2.75v14.5m-5.5-10h11m-11 5h11"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                        />
                    </svg>
                    Scoring guide
                </a>
            </nav>

            <div
                class="mt-auto rounded-xl border border-[#e7ece8] bg-[#f8faf8] p-4"
                id="scoring-guide"
            >
                <div
                    class="flex items-center gap-2 text-[11px] font-semibold text-[#426457]"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-[#59a989]"></span>
                    Scoring is ready
                </div>
                <p class="mt-2 text-[11px] leading-[1.65] text-[#88938d]">
                    A keyword baseline handles clear feedback. Ambiguous
                    comments get an optional second look.
                </p>
                <div
                    class="mt-3 flex items-center gap-2 border-t border-[#e8ede9] pt-3 text-[10px] text-[#98a19c]"
                >
                    <span
                        class="rounded bg-white px-1.5 py-1 font-medium text-[#74847b]"
                        >H</span
                    >
                    Harbor Desk demo
                </div>
            </div>
        </aside>

        <main class="min-h-screen lg:pl-[248px]">
            <header
                class="flex h-[68px] items-center justify-between border-b border-[#e7eae6] bg-white px-5 sm:px-8 lg:px-10"
            >
                <div class="flex items-center gap-2 text-[12px] text-[#929b96]">
                    <span class="hidden sm:inline">Workspace</span>
                    <span class="hidden text-[#c5ccc7] sm:inline">/</span>
                    <span class="font-medium text-[#40534a]"
                        >Comment inbox</span
                    >
                </div>
                <div class="flex items-center gap-4">
                    <span
                        class="hidden items-center gap-2 rounded-full bg-[#f1f7f3] px-3 py-1.5 text-[11px] font-medium text-[#56806d] sm:flex"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full bg-[#61ad88]"
                        ></span>
                        Demo workspace
                    </span>
                    <span
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-[#e6eee9] text-[11px] font-semibold text-[#426457]"
                        aria-label="Harbor Desk"
                        >HD</span
                    >
                </div>
            </header>

            <div
                class="mx-auto max-w-[1400px] px-5 pt-8 pb-12 sm:px-8 lg:px-10 lg:pt-10"
            >
                <section
                    class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end"
                >
                    <div>
                        <div
                            class="mb-2 flex items-center gap-2 text-[11px] font-semibold tracking-[0.12em] text-[#739083] uppercase"
                        >
                            <span>Customer voice</span
                            ><span class="text-[#c5cec8]">/</span
                            ><span>Overview</span>
                        </div>
                        <h1
                            class="text-[28px] font-semibold tracking-[-0.045em] text-[#20352c] sm:text-[32px]"
                        >
                            Comment inbox
                        </h1>
                        <p class="mt-1.5 text-[13px] text-[#87928b]">
                            Understand how customers feel about Harbor Desk.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center gap-2 self-start rounded-lg bg-[#174b3e] px-4 text-[12px] font-semibold text-white shadow-[0_2px_4px_rgba(23,75,62,0.12)] transition hover:bg-[#103d32] disabled:cursor-not-allowed disabled:opacity-50 sm:self-auto"
                        :disabled="totals.unscored === 0 || scoring.length > 0"
                        @click="scoreAll"
                    >
                        <svg
                            v-if="scoring.length === 0"
                            viewBox="0 0 20 20"
                            fill="none"
                            class="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path
                                d="M10 3v14M3 10h14"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                            />
                        </svg>
                        <span
                            v-else
                            class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"
                        ></span>
                        {{
                            scoring.length > 0
                                ? 'Scoring comments…'
                                : totals.unscored
                                  ? 'Score unscored comments'
                                  : 'All comments scored'
                        }}
                    </button>
                </section>

                <section
                    class="mt-7 grid grid-cols-1 gap-3 sm:grid-cols-3"
                    aria-label="Sentiment summary"
                >
                    <article
                        class="rounded-xl border border-[#e6eae6] bg-white p-4 shadow-[0_1px_2px_rgba(24,42,33,0.025)] sm:p-5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-medium text-[#87928b]"
                                >Comments in inbox</span
                            >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#f2f5f2] text-[#638071]"
                            >
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M3.5 5.25h13M3.5 10h13m-13 4.75h8"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span
                                class="text-[28px] font-semibold tracking-[-0.05em] text-[#263a30]"
                                >{{ totals.all }}</span
                            ><span class="text-[10px] text-[#9aa39e]"
                                >sample comments</span
                            >
                        </div>
                    </article>
                    <article
                        class="rounded-xl border border-[#e6eae6] bg-white p-4 shadow-[0_1px_2px_rgba(24,42,33,0.025)] sm:p-5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-medium text-[#87928b]"
                                >Positive sentiment</span
                            >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#edf6f1] text-[#459477]"
                            >
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="m4 11 3.5 3.5L16 6"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span
                                class="text-[28px] font-semibold tracking-[-0.05em] text-[#263a30]"
                                >{{ totals.positive }}</span
                            ><span class="text-[10px] text-[#9aa39e]"
                                >of {{ totals.all }} comments</span
                            >
                        </div>
                    </article>
                    <article
                        class="rounded-xl border border-[#e6eae6] bg-white p-4 shadow-[0_1px_2px_rgba(24,42,33,0.025)] sm:p-5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-medium text-[#87928b]"
                                >Needs a closer look</span
                            >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#fcf3e9] text-[#ca8b39]"
                            >
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M10 6v4m0 3h.01M8.4 3.9 2.9 13.4a1.8 1.8 0 0 0 1.56 2.7h11.08a1.8 1.8 0 0 0 1.56-2.7L11.6 3.9a1.85 1.85 0 0 0-3.2 0Z"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-2">
                            <span
                                class="text-[28px] font-semibold tracking-[-0.05em] text-[#263a30]"
                                >{{
                                    totals.negative +
                                    totals.mixed +
                                    totals.unscored
                                }}</span
                            ><span class="text-[10px] text-[#9aa39e]"
                                >negative, mixed or unscored</span
                            >
                        </div>
                    </article>
                </section>

                <section
                    class="mt-4 grid grid-cols-1 gap-3 xl:grid-cols-[1.35fr_1fr]"
                >
                    <article
                        class="rounded-xl border border-[#e6eae6] bg-white p-5 shadow-[0_1px_2px_rgba(24,42,33,0.025)] sm:p-6"
                    >
                        <div class="flex items-start justify-between">
                            <div>
                                <h2
                                    class="text-[13px] font-semibold text-[#31443a]"
                                >
                                    Sentiment snapshot
                                </h2>
                                <p class="mt-1 text-[11px] text-[#929b95]">
                                    A quick read across the current inbox
                                </p>
                            </div>
                            <span
                                class="rounded-md border border-[#edf0ed] px-2 py-1 text-[9px] font-medium tracking-wider text-[#8c9891] uppercase"
                                >All time</span
                            >
                        </div>
                        <div
                            class="mt-6 flex items-end gap-2"
                            aria-label="Sentiment distribution"
                        >
                            <div
                                v-for="item in sentimentSummary"
                                :key="item.label"
                                class="flex min-w-0 flex-1 flex-col gap-2"
                            >
                                <div
                                    class="flex items-baseline justify-between gap-1"
                                >
                                    <span class="text-[10px] text-[#8b9690]">{{
                                        item.label
                                    }}</span
                                    ><span
                                        class="text-[11px] font-semibold text-[#44584d]"
                                        >{{ item.value }}</span
                                    >
                                </div>
                                <div
                                    class="h-[7px] overflow-hidden rounded-full bg-[#f0f2ef]"
                                >
                                    <div
                                        class="h-full rounded-full transition-all"
                                        :class="item.color"
                                        :style="{
                                            width: `${totals.all ? (item.value / totals.all) * 100 : 0}%`,
                                            minWidth: item.value ? '8px' : '0',
                                        }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="mt-5 flex items-center gap-2 border-t border-[#f0f2ef] pt-4 text-[10px] text-[#929d96]"
                        >
                            <span
                                class="flex h-4 w-4 items-center justify-center rounded-full bg-[#edf6f1] text-[#479778]"
                                >✓</span
                            >
                            {{
                                totals.unscored
                                    ? `${totals.unscored} comment${totals.unscored === 1 ? '' : 's'} waiting to be scored`
                                    : 'Every comment has a sentiment score'
                            }}
                        </div>
                    </article>

                    <article
                        class="relative overflow-hidden rounded-xl border border-[#dbe8e1] bg-[#f0f6f2] p-5 sm:p-6"
                    >
                        <div
                            class="absolute -top-12 -right-7 h-36 w-36 rounded-full border border-[#dfebe4]"
                        ></div>
                        <div
                            class="absolute -top-6 -right-1 h-24 w-24 rounded-full border border-[#dfebe4]"
                        ></div>
                        <div
                            class="relative flex h-full flex-col justify-between gap-5"
                        >
                            <div>
                                <div
                                    class="flex items-center gap-2 text-[9px] font-semibold tracking-[0.14em] text-[#628673] uppercase"
                                >
                                    <span
                                        class="flex h-5 w-5 items-center justify-center rounded-md bg-white text-[#4b876d]"
                                        >✳</span
                                    >
                                    How scoring works
                                </div>
                                <p
                                    class="mt-3 max-w-[370px] text-[15px] leading-[1.55] font-medium tracking-[-0.02em] text-[#29483a]"
                                >
                                    Start with clear signals. Ask for a second
                                    opinion only when it’s not clear.
                                </p>
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-2 text-[9px] font-medium text-[#6d8678]"
                            >
                                <span
                                    class="rounded-md border border-[#dbe7df] bg-white/80 px-2.5 py-1.5"
                                    >① Keyword baseline</span
                                >
                                <span class="text-[#a4b8aa]">→</span>
                                <span
                                    class="rounded-md border border-[#dbe7df] bg-white/80 px-2.5 py-1.5"
                                    >② Optional LLM</span
                                >
                                <span class="text-[9px] text-[#90a398]"
                                    >when mixed</span
                                >
                            </div>
                        </div>
                    </article>
                </section>

                <section id="comments" class="mt-8 scroll-mt-6">
                    <div
                        class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
                    >
                        <div>
                            <h2
                                class="text-[16px] font-semibold tracking-[-0.025em] text-[#283b31]"
                            >
                                Recent comments
                            </h2>
                            <p class="mt-1 text-[11px] text-[#929b95]">
                                Sample customer feedback, ready for sentiment
                                scoring.
                            </p>
                        </div>
                        <label class="relative block w-full sm:w-[230px]">
                            <svg
                                viewBox="0 0 20 20"
                                fill="none"
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#9ba59f]"
                                aria-hidden="true"
                            >
                                <circle
                                    cx="8.8"
                                    cy="8.8"
                                    r="5.8"
                                    stroke="currentColor"
                                    stroke-width="1.4"
                                />
                                <path
                                    d="m13.2 13.2 3.3 3.3"
                                    stroke="currentColor"
                                    stroke-width="1.4"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Search comments"
                                class="h-9 w-full rounded-lg border border-[#e4e9e4] bg-white pr-3 pl-9 text-[11px] text-[#3b4c42] outline-none placeholder:text-[#a5aea8] focus:border-[#94b4a2] focus:ring-2 focus:ring-[#e7f0ea]"
                            />
                        </label>
                    </div>

                    <div
                        class="mt-4 flex flex-wrap gap-1.5"
                        aria-label="Filter by sentiment"
                    >
                        <button
                            v-for="filter in [
                                ['all', 'All comments'],
                                ['negative', 'Negative'],
                                ['mixed', 'Mixed'],
                                ['positive', 'Positive'],
                            ] as const"
                            :key="filter[0]"
                            type="button"
                            class="rounded-md px-3 py-1.5 text-[10px] font-medium transition"
                            :class="
                                activeFilter === filter[0]
                                    ? 'bg-[#294c3e] text-white'
                                    : 'border border-[#e4e9e4] bg-white text-[#7e8b83] hover:bg-[#f9fbf9]'
                            "
                            @click="activeFilter = filter[0]"
                        >
                            {{ filter[1]
                            }}<span class="ml-1.5 opacity-70">{{
                                filter[0] === 'all'
                                    ? totals.all
                                    : totals[filter[0]]
                            }}</span>
                        </button>
                    </div>

                    <div
                        v-if="notice"
                        role="status"
                        class="mt-3 rounded-lg border border-[#d6e9dd] bg-[#f0f8f3] px-3 py-2 text-[11px] text-[#46775b]"
                    >
                        {{ notice }}
                    </div>
                    <div
                        v-if="error"
                        role="alert"
                        class="mt-3 rounded-lg border border-[#f0d7d2] bg-[#fff4f1] px-3 py-2 text-[11px] text-[#a35549]"
                    >
                        {{ error }}
                    </div>

                    <div
                        class="mt-3 overflow-hidden rounded-xl border border-[#e6eae6] bg-white shadow-[0_1px_2px_rgba(24,42,33,0.025)]"
                    >
                        <article
                            v-for="(comment, index) in filteredComments"
                            :key="comment.id"
                            class="group flex flex-col gap-4 border-b border-[#edf0ed] px-4 py-4 last:border-b-0 sm:flex-row sm:items-center sm:px-5"
                        >
                            <span
                                class="mt-0.5 hidden h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#f2f5f2] text-[10px] font-semibold text-[#819087] sm:flex"
                                >{{ String(index + 1).padStart(2, '0') }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <div
                                    class="mb-1.5 flex flex-wrap items-center gap-2"
                                >
                                    <span
                                        class="text-[9px] font-semibold tracking-[0.09em] text-[#839087] uppercase"
                                        >Harbor Desk customer</span
                                    >
                                    <span
                                        class="h-0.5 w-0.5 rounded-full bg-[#c4ccc6]"
                                    ></span>
                                    <time class="text-[9px] text-[#a0a9a3]">{{
                                        formattedDate(comment.created_at)
                                    }}</time>
                                </div>
                                <p
                                    class="max-w-[800px] text-[12px] leading-[1.7] text-[#4a5950]"
                                >
                                    “{{ comment.body }}”
                                </p>
                            </div>
                            <div
                                class="flex shrink-0 items-center justify-between gap-3 sm:justify-end"
                            >
                                <span
                                    v-if="comment.sentiment"
                                    class="inline-flex min-w-[86px] items-center justify-center gap-1.5 rounded-full px-2.5 py-1.5 text-[9px] font-semibold capitalize"
                                    :class="{
                                        'bg-[#edf6f1] text-[#448469]':
                                            comment.sentiment.label ===
                                            'positive',
                                        'bg-[#fcf4e9] text-[#aa772f]':
                                            comment.sentiment.label === 'mixed',
                                        'bg-[#fbefed] text-[#b26459]':
                                            comment.sentiment.label ===
                                            'negative',
                                    }"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full"
                                        :class="{
                                            'bg-[#5aa486]':
                                                comment.sentiment.label ===
                                                'positive',
                                            'bg-[#d5a34d]':
                                                comment.sentiment.label ===
                                                'mixed',
                                            'bg-[#d4776b]':
                                                comment.sentiment.label ===
                                                'negative',
                                        }"
                                    ></span>
                                    {{ comment.sentiment.label }}
                                </span>
                                <span
                                    v-else
                                    class="inline-flex min-w-[86px] items-center justify-center rounded-full bg-[#f4f5f3] px-2.5 py-1.5 text-[9px] font-medium text-[#929b95]"
                                    >Not scored</span
                                >

                                <span
                                    v-if="comment.sentiment"
                                    class="hidden w-[75px] text-right text-[9px] text-[#9aa39d] sm:block"
                                    :title="`Score ${comment.sentiment.score.toFixed(2)}`"
                                >
                                    {{
                                        comment.sentiment.source === 'llm'
                                            ? 'LLM assist'
                                            : 'Keyword'
                                    }}
                                    ·
                                    {{ scorePercent(comment.sentiment.score) }}
                                </span>
                                <button
                                    type="button"
                                    class="flex h-8 items-center justify-center gap-1.5 rounded-md border border-[#e4e9e4] px-2.5 text-[9px] font-semibold text-[#64766b] transition hover:border-[#b8ccbf] hover:bg-[#f6faf7] disabled:cursor-wait disabled:opacity-60"
                                    :disabled="scoring.includes(comment.id)"
                                    @click="scoreComment(comment)"
                                >
                                    <span
                                        v-if="scoring.includes(comment.id)"
                                        class="h-3 w-3 animate-spin rounded-full border-2 border-[#cad6ce] border-t-[#4f8067]"
                                    ></span>
                                    <svg
                                        v-else
                                        viewBox="0 0 16 16"
                                        fill="none"
                                        class="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M8 2v12M2 8h12"
                                            stroke="currentColor"
                                            stroke-width="1.4"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                    {{
                                        comment.sentiment ? 'Re-score' : 'Score'
                                    }}
                                </button>
                            </div>
                        </article>

                        <div
                            v-if="filteredComments.length === 0"
                            class="px-5 py-12 text-center"
                        >
                            <p class="text-[12px] font-medium text-[#596b60]">
                                No matching comments
                            </p>
                            <p class="mt-1 text-[10px] text-[#9aa49d]">
                                Try another search or sentiment filter.
                            </p>
                        </div>
                    </div>
                    <div
                        class="mt-3 flex items-center justify-between px-1 text-[9px] text-[#9aa39d]"
                    >
                        <span
                            >Showing {{ filteredComments.length }} of
                            {{ totals.all }} sample comments</span
                        >
                        <span>Harbor Desk · Demo data</span>
                    </div>
                </section>

                <footer
                    class="mt-10 border-t border-[#e6eae6] pt-4 text-[9px] text-[#a0a9a3]"
                >
                    Sentiment Desk
                    <span class="mx-1.5 text-[#d0d6d1]">·</span> Keyword-first
                    triage with optional AI confirmation
                </footer>
            </div>
        </main>
    </div>
</template>
