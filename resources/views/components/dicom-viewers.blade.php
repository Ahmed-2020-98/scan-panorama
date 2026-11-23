{{-- DICOM viewer programs from center settings, grouped by platform. Expects $viewers = ViewerLink collection grouped by platform. --}}
@props(['viewers'])

@if ($viewers->isNotEmpty())
    <x-panel title="برامج عرض ملفات DICOM" subtitle="إذا لم يكن لديك برنامج لعرض DICOM، حمّل البرنامج المناسب لجهازك" icon="computer-desktop">
        <div class="grid gap-5 md:grid-cols-2">
            @foreach (\App\Models\ViewerLink::PLATFORMS as $platform => $label)
                @if ($viewers->has($platform))
                    <div>
                        <div class="mb-2 flex items-center gap-2 text-sm font-medium text-zinc-600">
                            <flux:icon :name="$platform === 'mobile' ? 'device-phone-mobile' : 'computer-desktop'" variant="mini" />
                            {{ $label }}
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($viewers[$platform] as $viewer)
                                <a href="{{ $viewer->url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:border-brand-300 hover:bg-brand-50" dir="ltr">
                                    <flux:icon.arrow-down-tray variant="micro" class="text-brand-600" />
                                    {{ $viewer->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </x-panel>
@endif
