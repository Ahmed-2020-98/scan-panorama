<x-layouts::public :title="'DICOM — '.$case->patient->name">
    <div class="mx-auto max-w-3xl space-y-6">
        <section class="film dark overflow-hidden rounded-2xl px-6 py-7 sm:px-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="eyebrow">ملفات DICOM</div>
                    <h1 class="mt-2 text-3xl leading-tight font-bold text-white">{{ $case->patient->name }}</h1>
                    <div class="mt-1 text-sm text-zinc-400">{{ $case->examType?->name ?? 'أشعة' }} · <span class="ltr-nums">{{ $case->exam_date->format('d/m/Y') }}</span></div>
                </div>
                <span class="ltr-nums rounded-md border border-phosphor/30 bg-phosphor/10 px-2.5 py-1 text-sm text-phosphor">{{ $case->case_code }}</span>
            </div>
        </section>

        <x-panel title="ملفات DICOM" icon="cube" subtitle="حمّل الملف وافتحه ببرنامج عرض الأشعة، أو ابعته لطبيبك.">
            @forelse ($files as $file)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 py-3 last:border-0" data-test="dicom-file">
                    <div class="min-w-0">
                        <div class="break-all text-sm font-medium text-zinc-800" dir="ltr">{{ $file->original_name }}</div>
                        <div class="text-xs text-zinc-500 ltr-nums">{{ $file->humanSize() }}</div>
                    </div>
                    <flux:button variant="primary" size="sm" icon="arrow-down-tray" :href="route('patient-share.file', [$case->patient_share_token, $file, 'download'])">تحميل</flux:button>
                </div>
            @empty
                <p class="text-sm text-zinc-600">لا توجد ملفات DICOM لهذه الحالة.</p>
            @endforelse
        </x-panel>

        <x-dicom-viewers :viewers="$viewers" />

        <div class="text-center">
            <flux:button variant="ghost" icon="folder-open" :href="route('patient-share.show', $case->patient_share_token)">كل ملفات الأشعة والتقرير</flux:button>
        </div>

        <p class="text-center text-xs text-zinc-400">
            هذا رابط خاص بك لتحميل ملفات DICOM. لا تشاركه إلا مع طبيبك.
            @if ($case->share_expires_at)
                صالح حتى <span class="ltr-nums">{{ $case->share_expires_at->format('d/m/Y') }}</span>.
            @endif
        </p>
    </div>
</x-layouts::public>
