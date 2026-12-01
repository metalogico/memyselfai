<script setup>
import { useId } from 'vue';

defineProps({
    handoffs: { type: Array, required: true },
    pendingId: Number,
    disabled: Boolean,
    hasTaskEdits: Boolean,
});
const feedback = defineModel('feedback', { type: String, required: true });
defineEmits(['review']);
const headingId = useId();
const outcomes = {
    pending: 'Awaiting review',
    approved: 'Approved',
    changes_requested: 'Changes requested',
};
const dateTime = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short' });

function formatTime(value) {
    return dateTime.format(new Date(value));
}
</script>

<template>
    <section
        :aria-labelledby="headingId"
        class="grid min-w-0 gap-3 rounded-lg border border-stone-200 bg-white p-3"
    >
        <h3 :id="headingId" class="text-sm font-semibold">Agent handoff</h3>
        <article
            v-for="handoff in handoffs"
            :key="handoff.id"
            class="grid min-w-0 gap-2 border-t border-stone-200 pt-3"
        >
            <header class="flex flex-wrap items-baseline justify-between gap-2 text-xs">
                <p class="font-semibold" :class="handoff.id === pendingId ? 'text-violet-800' : 'text-stone-700'">
                    {{ outcomes[handoff.outcome] }}
                </p>
                <p class="text-stone-500">
                    Submitted <time :datetime="handoff.submitted_at">{{ formatTime(handoff.submitted_at) }}</time>
                </p>
            </header>
            <p class="text-sm leading-5 break-words whitespace-pre-wrap text-stone-800">{{ handoff.summary }}</p>
            <a
                v-if="/^https?:\/\//i.test(handoff.url)"
                :href="handoff.url"
                target="_blank"
                rel="noopener noreferrer"
                class="w-fit rounded text-xs font-medium text-emerald-800 underline underline-offset-2"
            >Open deliverable</a>
            <p v-if="handoff.reviewed_at" class="text-xs text-stone-500">
                Reviewed <time :datetime="handoff.reviewed_at">{{ formatTime(handoff.reviewed_at) }}</time>
            </p>
            <div v-if="handoff.feedback" class="rounded-md bg-stone-50 p-2 text-xs leading-5 text-stone-700">
                <p class="font-semibold">Feedback</p>
                <p class="break-words whitespace-pre-wrap">{{ handoff.feedback }}</p>
            </div>
            <div v-if="handoff.id === pendingId" class="grid gap-2 pt-1">
                <label class="min-w-0">
                    <span class="label">Feedback for requested changes</span>
                    <textarea
                        v-model="feedback"
                        class="field resize-y"
                        rows="2"
                        maxlength="20000"
                        :disabled="disabled || hasTaskEdits"
                    ></textarea>
                </label>
                <p v-if="hasTaskEdits" class="text-xs text-stone-600">Save task edits before reviewing.</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        class="btn"
                        :disabled="disabled || hasTaskEdits || !feedback.trim()"
                        @click="$emit('review', 'request_changes')"
                    >Request changes</button>
                    <button
                        type="button"
                        class="btn btn-primary"
                        :disabled="disabled || hasTaskEdits"
                        @click="$emit('review', 'approve')"
                    >Approve</button>
                </div>
            </div>
        </article>
    </section>
</template>
