@props(['rec', 'user'])
@use('App\Enums\RecommendationAction', 'A')
@use('App\Enums\RecommendationStatus', 'S')
@php
    $actionClasses = match ($rec->action) {
        A::Buy => 'bg-accent-700 text-white',
        A::Sell => 'bg-red-700 text-white',
        A::Hold => 'bg-ink-700 text-white',
        A::Exit => 'bg-amber-600 text-white',
    };
    $statusClasses = match ($rec->status) {
        S::Open => 'bg-sky-50 text-sky-800 ring-sky-200',
        S::TargetHit => 'bg-accent-50 text-accent-800 ring-accent-200',
        S::SlHit => 'bg-red-50 text-red-800 ring-red-200',
        S::Exited => 'bg-amber-50 text-amber-900 ring-amber-200',
        S::Closed => 'bg-sand text-ink-700 ring-sand-300',
    };
    $num = fn ($v) => $v === null ? '—' : inr($v);
    $entry = $rec->entry_low && $rec->entry_high && (float) $rec->entry_low !== (float) $rec->entry_high
        ? inr($rec->entry_low).' – '.inr($rec->entry_high)
        : $num($rec->entry_low ?? $rec->entry_high);
    $files = $rec->files->whereNull('recommendation_update_id');
@endphp
<article class="card overflow-hidden" aria-labelledby="rec-{{ $rec->id }}-title">
    <div class="p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="rounded-md px-2.5 py-1 text-xs font-bold tracking-wider {{ $actionClasses }}">{{ $rec->action->getLabel() }}</span>
                <div>
                    <h3 id="rec-{{ $rec->id }}-title" class="heading-md">{{ $rec->instrument }}</h3>
                    <p class="text-xs text-ink-500">{{ $rec->exchange }} · {{ \App\Models\Plan::SEGMENTS[$rec->segment] ?? $rec->segment }}@if ($rec->plan && $rec->plan->name !== (\App\Models\Plan::SEGMENTS[$rec->segment] ?? null)) · {{ $rec->plan->name }}@endif</p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $statusClasses }}">{{ $rec->status->getLabel() }}</span>
                <p class="mt-1 text-xs text-ink-500"><time datetime="{{ $rec->published_at->toIso8601String() }}">{{ $rec->published_at->format('d M Y, h:i A') }}</time> IST</p>
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-sand-300 bg-sand-300 text-sm sm:grid-cols-5">
            <div class="bg-white px-3 py-2.5 sm:col-span-1"><dt class="text-xs text-ink-500">Entry range</dt><dd class="mt-0.5 font-semibold tabular-nums text-ink-900">{{ $entry }}</dd></div>
            <div class="bg-white px-3 py-2.5"><dt class="text-xs text-ink-500">Target 1</dt><dd class="mt-0.5 font-semibold tabular-nums text-accent-800">{{ $num($rec->target1) }}</dd></div>
            <div class="bg-white px-3 py-2.5"><dt class="text-xs text-ink-500">Target 2</dt><dd class="mt-0.5 font-semibold tabular-nums text-accent-800">{{ $num($rec->target2) }}</dd></div>
            <div class="bg-white px-3 py-2.5"><dt class="text-xs text-ink-500">Stop-loss</dt><dd class="mt-0.5 font-semibold tabular-nums text-red-700">{{ $num($rec->stop_loss) }}</dd></div>
            <div class="col-span-2 bg-white px-3 py-2.5 sm:col-span-1"><dt class="text-xs text-ink-500">Time horizon</dt><dd class="mt-0.5 font-semibold text-ink-900">{{ $rec->horizon ?: '—' }}</dd></div>
        </dl>

        @if ($rec->plan && ! $rec->plan->isSuitableFor($user))
            <p class="mt-4 flex gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">
                <x-site.icon name="alert" class="h-4 w-4 flex-none" />
                Suitability note: this research is designed for a {{ $rec->plan->min_risk_category->getLabel() }} risk profile; yours is {{ $user->risk_category?->getLabel() }}.
            </p>
        @endif

        @if ($rec->rationale)
            <div x-data="accordion(false)" class="mt-4">
                <h4 class="text-sm font-semibold text-ink-900">Rationale</h4>
                <div id="rec-{{ $rec->id }}-rationale" class="relative mt-1 text-sm leading-relaxed text-ink-700" :class="expanded ? '' : 'max-h-24 overflow-hidden'">
                    {!! nl2br(e($rec->rationale)) !!}
                    <div x-show="!expanded" class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-white"></div>
                </div>
                <button type="button" @click="toggle()" class="mt-1 text-sm font-medium text-accent-700 hover:underline" :aria-expanded="expanded.toString()" aria-controls="rec-{{ $rec->id }}-rationale">
                    <span x-text="expanded ? 'Show less' : 'Read full rationale'">Read full rationale</span>
                </button>
            </div>
        @endif

        @if ($rec->risk_disclosure)
            <p class="mt-3 text-xs text-ink-600"><strong>Call-specific disclosure:</strong> {{ $rec->risk_disclosure }}</p>
        @endif

        @if ($files->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($files as $file)
                    <li>
                        <a href="{{ route('research.files.download', $file) }}" class="inline-flex items-center gap-2 rounded-lg border border-sand-300 bg-white px-3 py-1.5 text-sm font-medium text-ink-800 hover:border-accent-300">
                            <x-site.icon name="document" class="h-4 w-4 text-accent-700" /> {{ $file->original_name }}
                            <span class="text-xs text-ink-400">{{ number_format($file->size / 1024) }} KB</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($rec->updates->isNotEmpty())
            <div x-data="accordion({{ $rec->status === S::Open ? 'true' : 'false' }})" class="mt-5 border-t border-sand-200 pt-4">
                <button type="button" @click="toggle()" class="flex items-center gap-2 text-sm font-semibold text-ink-900" :aria-expanded="expanded.toString()" aria-controls="rec-{{ $rec->id }}-updates">
                    Updates ({{ $rec->updates->count() }})
                    <x-site.icon name="chevron-down" class="h-4 w-4 transition-transform" ::class="expanded && 'rotate-180'" />
                </button>
                <ol id="rec-{{ $rec->id }}-updates" x-show="expanded" x-collapse class="relative mt-3 space-y-4 border-l-2 border-sand-300 pl-5">
                    @foreach ($rec->updates as $u)
                        <li class="relative">
                            <span class="absolute -left-[1.6rem] top-1 h-3 w-3 rounded-full border-2 border-white {{ $u->status ? 'bg-accent-600' : 'bg-ink-300' }}"></span>
                            <p class="text-xs text-ink-500">
                                <time datetime="{{ $u->created_at->toIso8601String() }}">{{ $u->created_at->format('d M Y, h:i A') }}</time>
                                · {{ \App\Models\RecommendationUpdate::TYPES[$u->type] ?? $u->type }}
                                @if ($u->status) · <strong class="text-ink-700">{{ $u->status->getLabel() }}</strong>@endif
                            </p>
                            <p class="mt-0.5 text-sm text-ink-800">{{ $u->note }}</p>
                            @if (! empty($u->changes))
                                <ul class="mt-1 text-xs text-ink-600">
                                    @foreach ($u->changes as $field => $change)
                                        <li>{{ str($field)->replace('_', ' ')->title() }}: {{ $change['old'] ?? '—' }} → <strong>{{ $change['new'] ?? '—' }}</strong></li>
                                    @endforeach
                                </ul>
                            @endif
                            @foreach ($u->files as $file)
                                <a href="{{ route('research.files.download', $file) }}" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-accent-700 underline">
                                    <x-site.icon name="document" class="h-3.5 w-3.5" /> {{ $file->original_name }}
                                </a>
                            @endforeach
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>

    <x-research.disclosure />
</article>
