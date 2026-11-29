<x-filament-widgets::widget>
    @php
        $risks = $this->getMedicalRiskAssessment();
        $externalTreatments = $this->getExternalTreatments();
        $timeline = $this->getClinicJourneyTimeline();
        $roadmap = $this->getFutureRoadmap();
        $allPlans = $this->getAllTreatmentPlans();
        $toothHistory = $this->getToothHistoryMap();
        $filterCounts = $this->getTimelineFilterCounts();
        $availableTeeth = $this->getAvailableTimelineTeeth();
        $availableDoctors = $this->getAvailableTimelineDoctors();
        $hasActiveFilters = ($this->typeFilter !== 'all' || $this->toothFilter !== 'all' || $this->doctorFilter !== 'all' || $this->historyFilter !== 'all' || !empty(trim($this->searchQuery)));
    @endphp

    <div class="space-y-6" 
         x-data="{ 
             currentFilter: @entangle('historyFilter'),
             isTimelineCollapsed: false,
             isTimelineMaximized: false,
             expandAllEntries: false,
             init() {
                 window.addEventListener('message', (e) => {
                     if (e.data && (e.data.type === 'DENTAL_ODONTOGRAM_UPDATED' || e.data.type === 'TOOTH_FINDING_SAVED')) {
                         $wire.refreshData();
                     }
                 });
                 window.addEventListener('focus', () => {
                     $wire.refreshData();
                 });
             }
         }"
         x-on:refresh-patient-360.window="$wire.refreshData()">

        {{-- 1. EXECUTIVE HEADER & CLINICAL STATS BAR --}}
        <div style="background: linear-gradient(135deg, #022c22 0%, #064e3b 45%, #0f172a 100%); color: #ffffff;"
             class="p-5 rounded-2xl border border-teal-700/50 shadow-xl relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -left-10 -top-10 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
                <div class="flex items-center gap-3.5">
                    <div style="background: linear-gradient(135deg, #0d9488 0%, #059669 100%); color: #ffffff;"
                         class="w-12 h-12 rounded-xl flex items-center justify-center shadow-lg shadow-teal-900/40 ring-1 ring-white/30 shrink-0">
                        <x-heroicon-o-shield-check class="w-7 h-7 text-white" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 style="color: #ffffff;" class="text-lg font-black tracking-tight">
                                {{ __('360° Comprehensive Medical & Dental Profile') }}
                            </h2>
                            <span style="background: rgba(16, 185, 129, 0.25); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.4);"
                                  class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full shrink-0">
                                {{ __('Unified Clinical View') }}
                            </span>
                        </div>
                        <p style="color: rgba(204, 251, 241, 0.9);" class="text-xs mt-0.5">
                            {{ __('Synchronized medical risk screening, clinic procedures, outside treatments, and 3D dental mapping.') }}
                        </p>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                    <button 
                        type="button"
                        wire:click="openAddExternalModal"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-teal-600 hover:bg-teal-500 active:scale-95 rounded-xl shadow-md transition-all border border-teal-400/40 cursor-pointer">
                        <x-heroicon-m-plus class="w-4 h-4 text-white" />
                        <span>{{ __('Log Outside Treatment') }}</span>
                    </button>

                    <a 
                        href="{{ \App\Filament\Resources\PatientResource::getUrl('chart', ['record' => $record]) }}" 
                        style="background: rgba(255, 255, 255, 0.15); border: 1px solid rgba(255, 255, 255, 0.25); color: #ffffff;"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold hover:bg-white/25 active:scale-95 rounded-xl backdrop-blur-md transition-all cursor-pointer">
                        <x-heroicon-m-sparkles class="w-4 h-4 text-amber-300" />
                        <span>{{ __('Open dental chart') }}</span>
                    </a>
                </div>
            </div>

            {{-- Metric Chips --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem;" class="mt-4 pt-4 border-t border-teal-700/40 text-xs relative z-10">
                <div style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.75rem; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);">
                    <div style="width: 2.5rem; height: 2.5rem; border-radius: 0.5rem; background: rgba(16, 185, 129, 0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <x-heroicon-o-check-circle class="w-5 h-5 text-emerald-300" />
                    </div>
                    <div>
                        <span style="font-size: 0.65rem; letter-spacing: 0.05em; text-transform: uppercase; color: #5eead4; display: block; font-weight: 800;">{{ __('Completed Inside') }}</span>
                        <strong style="font-size: 0.95rem; font-weight: 900; color: #ffffff; display: block;">{{ count(array_filter($timeline, fn($i) => ($i['source'] ?? '') === 'inside' && $i['type'] === 'procedure')) }} {{ __('Procedures') }}</strong>
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.75rem; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);">
                    <div style="width: 2.5rem; height: 2.5rem; border-radius: 0.5rem; background: rgba(20, 184, 166, 0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <x-heroicon-o-building-office-2 class="w-5 h-5 text-teal-300" />
                    </div>
                    <div>
                        <span style="font-size: 0.65rem; letter-spacing: 0.05em; text-transform: uppercase; color: #5eead4; display: block; font-weight: 800;">{{ __('Outside / Prior Work') }}</span>
                        <strong style="font-size: 0.95rem; font-weight: 900; color: #ffffff; display: block;">{{ count($externalTreatments) }} {{ __('Logged') }}</strong>
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.75rem; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);">
                    <div style="width: 2.5rem; height: 2.5rem; border-radius: 0.5rem; background: rgba(245, 158, 11, 0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <x-heroicon-o-clipboard-document-list class="w-5 h-5 text-amber-300" />
                    </div>
                    <div>
                        <span style="font-size: 0.65rem; letter-spacing: 0.05em; text-transform: uppercase; color: #5eead4; display: block; font-weight: 800;">{{ __('Treatment Plans') }}</span>
                        <strong style="font-size: 0.95rem; font-weight: 900; color: #ffffff; display: block;">{{ count($allPlans) }} {{ __('Total') }}</strong>
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.75rem; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);">
                    <div style="width: 2.5rem; height: 2.5rem; border-radius: 0.5rem; background: rgba(6, 182, 212, 0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <x-heroicon-o-sparkles class="w-5 h-5 text-cyan-300" />
                    </div>
                    <div>
                        <span style="font-size: 0.65rem; letter-spacing: 0.05em; text-transform: uppercase; color: #5eead4; display: block; font-weight: 800;">{{ __('Teeth Treated') }}</span>
                        <strong style="font-size: 0.95rem; font-weight: 900; color: #ffffff; display: block;">{{ count($toothHistory) }} {{ __('Teeth') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. INTERACTIVE TEETH WITH CLINICAL HISTORY (DEEP LINK TO 3D MODEL) --}}
        @if(count($toothHistory) > 0)
            <div class="p-4 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex items-center justify-between pb-2.5 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-sparkles class="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
                        <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                            {{ __('Teeth With Clinical History (Click to focus 3D Model)') }}
                        </h4>
                    </div>
                    <span class="text-[10px] text-gray-400 font-medium">
                        {{ count($toothHistory) }} {{ __('teeth treated inside or outside clinic') }}
                    </span>
                </div>

                <div class="flex items-center gap-2 mt-3 flex-wrap">
                    @foreach($toothHistory as $tNum => $tData)
                        @php
                            $hasCondition = !empty($tData['condition']) && ($tData['condition_raw'] ?? '') !== 'healthy';
                            $condColor = $tData['condition_color'] ?? 'indigo';
                            $badgeBg = match($condColor) {
                                'slate' => 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-200',
                                'purple' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/60 dark:text-purple-200',
                                'blue' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-200',
                                'cyan' => 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/60 dark:text-cyan-200',
                                'rose' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200',
                                'amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200',
                                'emerald' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200',
                                default => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200',
                            };
                            $totalEvents = ($tData['inside_count'] ?? 0) + ($tData['outside_count'] ?? 0) + ($tData['condition_count'] ?? 0);
                        @endphp
                        <button 
                            type="button"
                            wire:click="openTooth3DModal('{{ $tNum }}')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-all shadow-sm active:scale-95 group hover:ring-2 hover:ring-primary-400
                                {{ ($tData['inside_count'] ?? 0) > 0 && ($tData['outside_count'] ?? 0) > 0 
                                    ? 'bg-gradient-to-r from-emerald-50 to-indigo-50 border-emerald-300 dark:from-emerald-950/40 dark:to-indigo-950/40 dark:border-emerald-700 text-emerald-900 dark:text-emerald-200 hover:border-emerald-500' 
                                    : (($tData['inside_count'] ?? 0) > 0 
                                        ? 'bg-emerald-50/80 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 hover:border-emerald-400' 
                                        : (($tData['outside_count'] ?? 0) > 0
                                            ? 'bg-indigo-50/80 border-indigo-200 dark:bg-indigo-950/30 dark:border-indigo-800 text-indigo-800 dark:text-indigo-300 hover:border-indigo-400'
                                            : 'bg-slate-50 border-slate-200 dark:bg-slate-800/40 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:border-slate-400')) }}">
                            <span>🦷 #{{ $tNum }}</span>
                            @if($hasCondition)
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-tight {{ $badgeBg }}">
                                    {{ $tData['condition'] }}
                                </span>
                            @else
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-tight bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ __('Treated') }}
                                </span>
                            @endif
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-white/80 dark:bg-gray-800 shadow-xs">
                                {{ $totalEvents > 0 ? $totalEvents : 1 }}
                            </span>
                            <x-heroicon-m-chevron-right class="w-3 h-3 opacity-0 group-hover:opacity-100 transition-opacity" />
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 3. CRITICAL MEDICAL RISK & SCREENING ASSESSMENT RIBBON --}}
        <div class="p-4 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-shield-check class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                    <h3 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                        {{ __('Critical Medical Risk & Screening Assessment') }}
                    </h3>
                </div>
                <span class="text-[10px] text-gray-500 dark:text-gray-400 font-medium">
                    {{ __('Nuanced Screening • Explicit Negative vs. Missing Data') }}
                </span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.75rem;" class="mt-3">
                @foreach($risks as $key => $risk)
                    @php
                        $color = $risk['color'] ?? 'slate';
                        $bgClass = match($color) {
                            'rose' => 'bg-rose-50/90 border-rose-300 dark:bg-rose-950/30 dark:border-rose-900/60',
                            'amber' => 'bg-amber-50/90 border-amber-300 dark:bg-amber-950/30 dark:border-amber-900/60',
                            'emerald' => 'bg-emerald-50/90 border-emerald-300 dark:bg-emerald-950/30 dark:border-emerald-900/60',
                            default => 'bg-gray-50 border-gray-300 dark:bg-gray-800/40 dark:border-gray-700',
                        };
                        $badgeClass = match($color) {
                            'rose' => 'bg-rose-100 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border-rose-300',
                            'amber' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/80 dark:text-amber-200 border-amber-300',
                            'emerald' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-900/80 dark:text-emerald-200 border-emerald-300',
                            default => 'bg-gray-200 text-gray-900 dark:bg-gray-700 dark:text-gray-300 border-gray-300',
                        };
                    @endphp
                    <div class="p-3.5 rounded-lg border {{ $bgClass }} flex flex-col justify-between shadow-xs">
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-1.5">
                                <span class="text-xs font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wider flex-1 min-w-0 pr-1 break-words">
                                    {{ $risk['title'] }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $badgeClass }} shrink-0 whitespace-nowrap shadow-2xs">
                                    {{ $risk['badge'] }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-gray-700 dark:text-gray-300 break-words">
                                {{ $risk['description'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- 4. THREE-COLUMN INTEGRATED CLINICAL GRID --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;" class="my-6">

            {{-- COLUMN 1: OUTSIDE CLINIC HISTORY LOG --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col">
                <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <x-heroicon-o-building-office-2 class="w-5 h-5 text-indigo-500 shrink-0" />
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ __('Outside Clinic History') }}</h4>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ __('External treatments & prior work') }}</p>
                        </div>
                    </div>
                    <button 
                        type="button"
                        wire:click="openAddExternalModal"
                        style="background-color: #4f46e5; color: #ffffff;"
                        class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-lg shadow-sm transition-colors cursor-pointer hover:opacity-90">
                        <x-heroicon-m-plus class="w-3.5 h-3.5" />
                        <span>{{ __('Log Record') }}</span>
                    </button>
                </div>

                <div class="p-4 flex-1 space-y-3 overflow-y-auto max-h-[620px]">
                    @forelse($externalTreatments as $ext)
                        <div class="p-3.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40 relative group hover:border-indigo-300 dark:hover:border-indigo-700 transition-all cursor-pointer"
                             wire:click="openExternalModal({{ $ext->id }})">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if($ext->tooth_number_fdi)
                                        <button 
                                            type="button"
                                            wire:click.stop="openTooth3DModal('{{ $ext->tooth_number_fdi }}')"
                                            class="px-2 py-0.5 text-xs font-bold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/80 dark:text-indigo-200 hover:bg-indigo-200 flex items-center gap-1 shadow-xs"
                                            title="{{ __('Click to view Tooth in 3D') }}">
                                            <span>🦷 #{{ $ext->tooth_number_fdi }}</span>
                                            <x-heroicon-m-sparkles class="w-3 h-3 text-indigo-600 dark:text-indigo-400" />
                                        </button>
                                    @else
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded bg-gray-200 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                            {{ __('General') }}
                                        </span>
                                    @endif
                                    <h5 class="text-xs font-bold text-gray-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                        {{ $ext->procedure_title }}
                                    </h5>
                                </div>

                                <button 
                                    type="button"
                                    wire:click.stop="deleteExternalTreatment({{ $ext->id }})"
                                    wire:confirm="Are you sure you want to remove this external treatment record?"
                                    class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-red-500 transition-opacity p-0.5"
                                    title="{{ __('Delete record') }}">
                                    <x-heroicon-m-trash class="w-3.5 h-3.5" />
                                </button>
                            </div>

                            <div class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-400">
                                @if($ext->performed_year || $ext->clinic_or_doctor_name)
                                    <div class="flex items-center gap-3 text-[11px] text-gray-500">
                                        @if($ext->performed_year)
                                            <span>📅 {{ $ext->performed_year }}</span>
                                        @endif
                                        @if($ext->clinic_or_doctor_name)
                                            <span>🏥 {{ $ext->clinic_or_doctor_name }}</span>
                                        @endif
                                    </div>
                                @endif

                                @if($ext->notes)
                                    <p class="mt-1 text-xs text-gray-700 dark:text-gray-300 italic line-clamp-2">
                                        &ldquo;{{ $ext->notes }}&rdquo;
                                    </p>
                                @endif
                            </div>

                            <div class="mt-2.5 pt-2 border-t border-gray-200/70 dark:border-gray-700/60 flex items-center justify-between text-[10px] text-gray-400 dark:text-gray-500">
                                <span>{{ __('Logged by:') }} <strong class="text-gray-600 dark:text-gray-400">{{ $ext->creator?->name ?? 'Staff' }}</strong></span>
                                <span class="text-indigo-600 dark:text-indigo-400 font-semibold group-hover:underline">{{ __('View Details →') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-10 text-gray-400 dark:text-gray-500 text-xs">
                            <x-heroicon-o-document-text class="w-8 h-8 mx-auto mb-2 text-gray-300 dark:text-gray-600" />
                            <p>{{ __('No outside dental treatments logged.') }}</p>
                            <button 
                                type="button" 
                                wire:click="openAddExternalModal"
                                class="mt-2 text-xs text-indigo-600 dark:text-indigo-400 font-bold hover:underline">
                                {{ __('+ Log Prior Treatments (Crowns, Implants, RCTs)') }}
                            </button>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- COLUMN 2: UNIFIED CHRONOLOGICAL JOURNEY TIMELINE --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col transition-all duration-200"
                 :class="isTimelineMaximized ? 'order-first ring-2 ring-emerald-500/30 shadow-lg' : ''"
                 :style="isTimelineMaximized ? 'grid-column: 1 / -1;' : ''">
                
                {{-- HEADER (WITH OPEN/CLOSE & MAXIMIZE CONTROLS - 0MS INSTANT) --}}
                <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/20 space-y-2">
                    {{-- Row 1: Title, count badge, and Open/Close Toggle --}}
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <x-heroicon-o-clock class="w-5 h-5" />
                            </div>
                            <div class="min-w-0 flex items-center gap-2 flex-wrap">
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ __('Unified Clinical Logs') }}</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 whitespace-nowrap {{ $hasActiveFilters ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300' }}">
                                    {{ count($timeline) }} {{ $hasActiveFilters ? 'of ' . $filterCounts['all'] : '' }} {{ __('Records') }}
                                </span>
                            </div>
                        </div>

                        {{-- Open / Close Toggle Button (Instant 0ms Client-Side Alpine Toggle) --}}
                        <button 
                            type="button" 
                            @click="isTimelineCollapsed = !isTimelineCollapsed"
                            class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg border transition-all active:scale-95 cursor-pointer"
                            :class="isTimelineCollapsed ? 'bg-primary-600 text-white border-primary-600 hover:bg-primary-500 shadow-xs' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-200 dark:hover:bg-gray-700'">
                            <x-heroicon-m-chevron-down class="w-3.5 h-3.5" x-show="isTimelineCollapsed" />
                            <x-heroicon-m-chevron-up class="w-3.5 h-3.5" x-show="!isTimelineCollapsed" />
                            <span x-text="isTimelineCollapsed ? 'Open Logs' : 'Close Logs'">{{ __('Close Logs') }}</span>
                        </button>
                    </div>

                    {{-- Row 2 (When Open): Subtitle and Detail/Maximize Controls --}}
                    <div x-show="!isTimelineCollapsed" class="flex items-center justify-between gap-2 pt-0.5">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate min-w-0 flex-1">{{ __('Procedures, appointments, 3D odontogram findings & outside history') }}</p>
                        
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button 
                                type="button" 
                                @click="expandAllEntries = !expandAllEntries"
                                class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-xs active:scale-95 cursor-pointer"
                                title="{{ __('Expand or collapse detailed inline protocol information') }}">
                                <x-heroicon-m-arrows-pointing-out class="w-3 h-3 transition-transform duration-200" ::class="expandAllEntries ? 'rotate-180 text-emerald-500' : ''" />
                                <span x-text="expandAllEntries ? 'Collapse' : 'Expand Details'">{{ __('Expand Details') }}</span>
                            </button>

                            <button 
                                type="button" 
                                @click="isTimelineMaximized = !isTimelineMaximized"
                                class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-xs active:scale-95 cursor-pointer"
                                :title="isTimelineMaximized ? 'Restore to column' : 'Expand to full width'">
                                <x-heroicon-m-arrows-pointing-in class="w-3 h-3 text-emerald-600" x-show="isTimelineMaximized" />
                                <x-heroicon-m-arrows-pointing-out class="w-3 h-3 text-emerald-600" x-show="!isTimelineMaximized" />
                                <span x-text="isTimelineMaximized ? 'Restore' : 'Maximize'">{{ __('Maximize') }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- COLLAPSED STATE VIEW (Instant Alpine Toggle) --}}
                <div x-show="isTimelineCollapsed" x-cloak class="p-4 bg-gray-50/60 dark:bg-gray-800/30 text-center flex flex-col items-center justify-center py-6 space-y-2">
                    <x-heroicon-o-bars-3-bottom-left class="w-7 h-7 text-gray-400 dark:text-gray-500" />
                    <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                        {{ __('Unified Clinical Logs are closed (') }}{{ count($timeline) }} {{ __('entries available)') }}
                    </p>
                    <div class="flex items-center gap-1.5 flex-wrap justify-center text-[10px] text-gray-500">
                        <span>💉 {{ $filterCounts['procedure'] }} {{ __('Procedures') }}</span> &bull;
                        <span>📅 {{ $filterCounts['appointment'] }} {{ __('Visits') }}</span> &bull;
                        <span>🦷 {{ $filterCounts['condition'] }} {{ __('Findings') }}</span> &bull;
                        <span>💊 {{ $filterCounts['prescription'] }} {{ __('Rx') }}</span> &bull;
                        <span>🏥 {{ $filterCounts['external'] }} {{ __('Outside') }}</span>
                    </div>
                    <button 
                        type="button" 
                        @click="isTimelineCollapsed = false"
                        class="mt-2 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-primary-600 hover:bg-primary-500 rounded-lg shadow-sm transition-all active:scale-95">
                        <x-heroicon-m-chevron-down class="w-4 h-4" />
                        <span>{{ __('Expand Unified Logs') }}</span>
                    </button>
                </div>

                {{-- OPEN STATE: COMPREHENSIVE FILTER TOOLBAR & STREAM --}}
                <div x-show="!isTimelineCollapsed" class="flex flex-col flex-1">
                    {{-- OPEN STATE: COMPREHENSIVE FILTER TOOLBAR --}}
                    <div class="p-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 space-y-2.5">
                        {{-- Row 1: Event Type Quick Pills with Live Counts --}}
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-thin">
                            <button 
                                type="button" 
                                wire:click="setTypeFilter('all')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'all' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 shadow-xs' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-100 border border-gray-200 dark:border-gray-700' }}">
                                <span>{{ __('⚡ All Types') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'all' ? 'bg-white/20 text-white dark:bg-black/20 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-700 text-gray-500' }}">
                                    {{ $filterCounts['all'] }}
                                </span>
                            </button>

                            <button 
                                type="button" 
                                wire:click="setTypeFilter('procedure')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'procedure' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-gray-800 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 border border-emerald-200 dark:border-emerald-900' }}">
                                <span>{{ __('💉 Procedures') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'procedure' ? 'bg-emerald-800 text-white' : 'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300' }}">
                                    {{ $filterCounts['procedure'] }}
                                </span>
                            </button>

                            <button 
                                type="button" 
                                wire:click="setTypeFilter('appointment')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'appointment' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white dark:bg-gray-800 text-sky-700 dark:text-sky-400 hover:bg-sky-50 border border-sky-200 dark:border-sky-900' }}">
                                <span>{{ __('📅 Visits') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'appointment' ? 'bg-sky-800 text-white' : 'bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300' }}">
                                    {{ $filterCounts['appointment'] }}
                                </span>
                            </button>

                            <button 
                                type="button" 
                                wire:click="setTypeFilter('condition')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'condition' ? 'bg-cyan-600 text-white shadow-xs' : 'bg-white dark:bg-gray-800 text-cyan-700 dark:text-cyan-400 hover:bg-cyan-50 border border-cyan-200 dark:border-cyan-900' }}">
                                <span>{{ __('🦷 3D Teeth') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'condition' ? 'bg-cyan-800 text-white' : 'bg-cyan-100 dark:bg-cyan-950 text-cyan-800 dark:text-cyan-300' }}">
                                    {{ $filterCounts['condition'] }}
                                </span>
                            </button>

                            <button 
                                type="button" 
                                wire:click="setTypeFilter('external')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'external' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-gray-800 text-indigo-700 dark:text-indigo-400 hover:bg-indigo-50 border border-indigo-200 dark:border-indigo-900' }}">
                                <span>{{ __('🏥 Outside Work') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'external' ? 'bg-indigo-800 text-white' : 'bg-indigo-100 dark:bg-indigo-950 text-indigo-800 dark:text-indigo-300' }}">
                                    {{ $filterCounts['external'] }}
                                </span>
                            </button>

                            <button 
                                type="button" 
                                wire:click="setTypeFilter('prescription')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'prescription' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white dark:bg-gray-800 text-amber-700 dark:text-amber-400 hover:bg-amber-50 border border-amber-200 dark:border-amber-900' }}">
                                <span>{{ __('💊 Prescriptions') }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'prescription' ? 'bg-amber-800 text-white' : 'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300' }}">
                                    {{ $filterCounts['prescription'] }}
                                </span>
                            </button>

                            @if(($filterCounts['voice_note'] ?? 0) > 0)
                                <button 
                                    type="button" 
                                    wire:click="setTypeFilter('voice_note')"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg whitespace-nowrap transition-all {{ $typeFilter === 'voice_note' ? 'bg-purple-600 text-white shadow-xs' : 'bg-white dark:bg-gray-800 text-purple-700 dark:text-purple-400 hover:bg-purple-50 border border-purple-200 dark:border-purple-900' }}">
                                    <span>{{ __('🎙️ Voice Notes') }}</span>
                                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $typeFilter === 'voice_note' ? 'bg-purple-800 text-white' : 'bg-purple-100 dark:bg-purple-950 text-purple-800 dark:text-purple-300' }}">
                                        {{ $filterCounts['voice_note'] }}
                                    </span>
                                </button>
                            @endif
                        </div>

                        {{-- Row 2: Search Box, Teeth Filter, Doctor Filter, Source, Sort & Reset --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 text-xs">
                            {{-- Search Input --}}
                            <div class="lg:col-span-4 relative">
                                <x-heroicon-m-magnifying-glass class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5 pointer-events-none" />
                                <input 
                                    type="text" 
                                    wire:model.live.debounce.250ms="searchQuery"
                                    placeholder="{{ __('Search procedures, crowns, notes...') }}"
                                    class="w-full pl-8 pr-7 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 focus:ring-1 focus:ring-primary-500 focus:border-primary-500 shadow-2xs" />
                                @if(!empty($searchQuery))
                                    <button 
                                        type="button" 
                                        wire:click="$set('searchQuery', '')" 
                                        class="absolute right-2 top-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                                        <x-heroicon-m-x-mark class="w-3.5 h-3.5" />
                                    </button>
                                @endif
                            </div>

                            {{-- Tooth Filter Dropdown --}}
                            <div class="lg:col-span-3">
                                <select 
                                    wire:model.live="toothFilter"
                                    class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-1 focus:ring-primary-500 focus:border-primary-500 shadow-2xs">
                                    <option value="all">{{ __('🦷 All Teeth') }}</option>
                                    <option value="general">{{ __('General (No Tooth)') }}</option>
                                    @foreach($availableTeeth as $tNum)
                                        <option value="{{ $tNum }}">{{ __('Tooth #') }}{{ $tNum }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Doctor Filter Dropdown --}}
                            <div class="lg:col-span-3">
                                <select 
                                    wire:model.live="doctorFilter"
                                    class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-1 focus:ring-primary-500 focus:border-primary-500 shadow-2xs">
                                    <option value="all">{{ __('👨‍⚕️ All Doctors') }}</option>
                                    @foreach($availableDoctors as $doc)
                                        <option value="{{ $doc }}">{{ $doc }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Sort & Source & Reset (lg:col-span-2) --}}
                            <div class="lg:col-span-2 flex items-center gap-1 justify-end">
                                {{-- Inside / Outside Source --}}
                                <div class="flex items-center bg-gray-200 dark:bg-gray-700 p-0.5 rounded-lg text-[10px] font-bold">
                                    <button 
                                        type="button" 
                                        wire:click="setHistoryFilter('all')"
                                        class="px-1.5 py-0.5 rounded {{ $historyFilter === 'all' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-2xs' : 'text-gray-500 hover:text-gray-900' }}"
                                        title="{{ __('All sources') }}">
                                        {{ __('All') }}
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="setHistoryFilter('internal')"
                                        class="px-1.5 py-0.5 rounded {{ $historyFilter === 'internal' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-2xs' : 'text-gray-500 hover:text-gray-900' }}"
                                        title="{{ __('Inside Clinic') }}">
                                        {{ __('In') }}
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="setHistoryFilter('external')"
                                        class="px-1.5 py-0.5 rounded {{ $historyFilter === 'external' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-2xs' : 'text-gray-500 hover:text-gray-900' }}"
                                        title="{{ __('Outside Clinic') }}">
                                        {{ __('Out') }}
                                    </button>
                                </div>

                                {{-- Sort Order Toggle --}}
                                <button 
                                    type="button" 
                                    wire:click="setSortOrder('{{ $sortOrder === 'desc' ? 'asc' : 'desc' }}')"
                                    class="p-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-100 shadow-2xs"
                                    title="Toggle Date Sort Order: {{ $sortOrder === 'desc' ? 'Newest First' : 'Oldest First' }}">
                                    <x-heroicon-m-arrows-up-down class="w-3.5 h-3.5" />
                                </button>

                                {{-- Reset Filters --}}
                                @if($hasActiveFilters)
                                    <button 
                                        type="button" 
                                        wire:click="resetTimelineFilters"
                                        class="px-2 py-1 text-[10px] font-bold rounded-lg bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900 hover:bg-rose-100 transition-colors"
                                        title="{{ __('Clear all active filters') }}">
                                        {{ __('Reset') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Active Filter Feedback Bar --}}
                        @if($hasActiveFilters)
                            <div class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400 pt-1 border-t border-gray-200/60 dark:border-gray-700/50">
                                <span>
                                    {{ __('Filtered:') }} <strong class="text-gray-800 dark:text-gray-200">{{ count($timeline) }}</strong> {{ __('matching records') }}
                                </span>
                                <button 
                                    type="button" 
                                    wire:click="resetTimelineFilters"
                                    class="text-primary-600 dark:text-primary-400 font-bold hover:underline">
                                    {{ __('Show all') }} {{ $filterCounts['all'] }} {{ __('entries →') }}
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- TIMELINE LOG ENTRIES STREAM --}}
                    <div class="p-4 flex-1 overflow-y-auto max-h-[640px]">
                        @if(count($timeline) > 0)
                            <div class="relative border-l-2 border-gray-200 dark:border-gray-800 ml-3 pl-4 space-y-4">
                                @foreach($timeline as $item)
                                    @php
                                        $itemKey = $item['key'] ?? "log-{$loop->index}";
                                        // Expand state is handled client-side by Alpine (expandAllEntries || itemExpanded)
                                        $isOutside = ($item['source'] ?? '') === 'outside';
                                        $dotColor = match($item['type']) {
                                            'procedure' => 'bg-emerald-500 ring-emerald-100 dark:ring-emerald-950',
                                            'external' => 'bg-indigo-500 ring-indigo-100 dark:ring-indigo-950',
                                            'prescription' => 'bg-amber-500 ring-amber-100 dark:ring-amber-950',
                                            'appointment' => 'bg-sky-500 ring-sky-100 dark:ring-sky-950',
                                            'condition' => 'bg-cyan-500 ring-cyan-100 dark:ring-cyan-950',
                                            'voice_note' => 'bg-purple-500 ring-purple-100 dark:ring-purple-950',
                                            default => 'bg-gray-400 ring-gray-100 dark:ring-gray-950',
                                        };
                                        $clickHandler = match($item['type']) {
                                            'procedure' => "openProcedureModal({$item['id']})",
                                            'external' => "openExternalModal({$item['id']})",
                                            'prescription' => "openPrescriptionModal({$item['id']})",
                                            'appointment' => "openVisitModal({$item['id']})",
                                            'condition' => (!empty($item['tooth_number_fdi']) ? "openTooth3DModal('{$item['tooth_number_fdi']}')" : null),
                                            default => null,
                                        };
                                    @endphp
                                    <div class="relative group" wire:key="{{ $itemKey }}" x-data="{ itemExpanded: false }">
                                        {{-- Timeline Dot --}}
                                        <div class="absolute -left-[23px] top-2.5 w-3 h-3 rounded-full {{ $dotColor }} ring-4"></div>

                                        <div class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40 hover:border-primary-400 dark:hover:border-primary-600 transition-all shadow-xs">
                                            {{-- Item Header --}}
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex items-start gap-1.5 min-w-0 flex-1">
                                                    @if(!empty($item['tooth_number_fdi']))
                                                        <button 
                                                            type="button"
                                                            wire:click.stop="openTooth3DModal('{{ $item['tooth_number_fdi'] }}')"
                                                            class="shrink-0 px-2 py-0.5 text-[10px] font-black rounded-md bg-primary-100 text-primary-900 dark:bg-primary-900/60 dark:text-primary-200 hover:bg-primary-200 flex items-center gap-0.5 shadow-2xs transition-transform active:scale-95 cursor-pointer"
                                                            title="{{ __('Click to view Tooth in 3D') }}">
                                                            <span>🦷 #{{ $item['tooth_number_fdi'] }}</span>
                                                        </button>
                                                    @endif

                                                    <h5 
                                                        @click="itemExpanded = !itemExpanded"
                                                        class="text-xs font-bold text-gray-900 dark:text-white group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors cursor-pointer min-w-0 flex-1 break-words leading-snug">
                                                        {{ $item['title'] }}
                                                    </h5>
                                                </div>

                                                <div class="flex items-center gap-2 shrink-0">
                                                    <span class="text-[10px] font-medium text-gray-400 dark:text-gray-500 whitespace-nowrap">
                                                        {{ $item['display_date'] ?? $item['date']->format('M d, Y') }}
                                                    </span>

                                                    {{-- Expand/Collapse Inline Toggle (Instant 0ms Client-Side) --}}
                                                    <button 
                                                        type="button" 
                                                        @click="itemExpanded = !itemExpanded"
                                                        class="p-0.5 rounded text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition-colors active:scale-90 cursor-pointer"
                                                        :title="(expandAllEntries || itemExpanded) ? 'Collapse inline details' : 'Expand inline details'">
                                                        <x-heroicon-m-chevron-down class="w-4 h-4 transition-transform duration-200" ::class="(expandAllEntries || itemExpanded) ? 'rotate-180 text-primary-500' : ''" />
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 flex items-center justify-between gap-2 flex-wrap">
                                                <span class="min-w-0 flex-1 truncate">{{ __('Doctor/Source:') }} <strong class="text-gray-700 dark:text-gray-300">{{ $item['doctor'] }}</strong></span>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold whitespace-nowrap {{ $isOutside ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300' }}">
                                                        {{ $item['status'] }}
                                                    </span>
                                                    @if($clickHandler)
                                                        <button 
                                                            type="button" 
                                                            wire:click="{{ $clickHandler }}"
                                                            class="text-[10px] font-bold text-primary-600 dark:text-primary-400 hover:underline shrink-0 cursor-pointer">
                                                            {{ __('Detail →') }}
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- EXPANDABLE INLINE CLINICAL PROTOCOL DETAILS (Instant Alpine Toggle) --}}
                                            <div x-show="expandAllEntries || itemExpanded" 
                                                 x-cloak
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                                 x-transition:enter-end="opacity-100 translate-y-0"
                                                 class="mt-2.5 pt-2.5 border-t border-gray-200/80 dark:border-gray-700/80 space-y-1.5 text-xs text-gray-700 dark:text-gray-300">
                                                    @if($item['type'] === 'procedure')
                                                        @if(!empty($item['details']['anesthetic']))
                                                            <p>💉 <strong class="text-gray-800 dark:text-gray-200">{{ __('Anesthetic:') }}</strong> {{ $item['details']['anesthetic'] }}</p>
                                                        @endif
                                                        @if(!empty($item['details']['materials']))
                                                            <p>🧪 <strong class="text-gray-800 dark:text-gray-200">{{ __('Materials:') }}</strong> {{ is_array($item['details']['materials']) ? implode(', ', $item['details']['materials']) : $item['details']['materials'] }}</p>
                                                        @endif
                                                        @if(!empty($item['details']['tools']))
                                                            <p>🔧 <strong class="text-gray-800 dark:text-gray-200">{{ __('Tools:') }}</strong> {{ is_array($item['details']['tools']) ? implode(', ', $item['details']['tools']) : $item['details']['tools'] }}</p>
                                                        @endif
                                                        @if(!empty($item['details']['hemostasis']))
                                                            <p class="text-emerald-600 dark:text-emerald-400 font-semibold">✨ {{ $item['details']['hemostasis'] }}</p>
                                                        @endif
                                                        @if(!empty($item['details']['notes']))
                                                            <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-800/80 p-2 rounded border border-gray-100 dark:border-gray-800">
                                                                &ldquo;{{ $item['details']['notes'] }}&rdquo;
                                                            </p>
                                                        @endif
                                                        @if($clickHandler)
                                                            <button 
                                                                type="button" 
                                                                wire:click="{{ $clickHandler }}"
                                                                class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold hover:underline block mt-1">
                                                                {{ __('View Complete Surgical / Clinical Record →') }}
                                                            </button>
                                                        @endif
                                                    @elseif($item['type'] === 'appointment')
                                                        @if(!empty($item['details']['operatory']))
                                                            <p>🏢 <strong class="text-gray-800 dark:text-gray-200">{{ __('Operatory:') }}</strong> {{ $item['details']['operatory'] }}</p>
                                                        @endif
                                                        @if(!empty($item['details']['chief_complaint']))
                                                            <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-800/80 p-2 rounded border border-gray-100 dark:border-gray-800">
                                                                {{ __('Chief Complaint: “') }}{{ $item['details']['chief_complaint'] }}&rdquo;
                                                            </p>
                                                        @endif
                                                        @if(!empty($item['details']['notes']))
                                                            <p class="italic text-gray-500">{{ __('Visit Notes: “') }}{{ $item['details']['notes'] }}&rdquo;</p>
                                                        @endif
                                                        @if($clickHandler)
                                                            <button 
                                                                type="button" 
                                                                wire:click="{{ $clickHandler }}"
                                                                class="text-[10px] text-sky-600 dark:text-sky-400 font-bold hover:underline block mt-1">
                                                                {{ __('View Clinic Visit Record →') }}
                                                            </button>
                                                        @endif
                                                    @elseif($item['type'] === 'condition')
                                                        <div class="flex items-center justify-between">
                                                            <div class="flex items-center gap-2">
                                                                <span class="font-bold text-cyan-700 dark:text-cyan-300">{{ __('🦷 Documented in 3D:') }} {{ $item['details']['condition'] ?? '' }}</span>
                                                                @php
                                                                    $cStatus = $item['details']['clinical_status'] ?? 'existing';
                                                                @endphp
                                                                @if($cStatus === 'needs_treatment')
                                                                    <span class="px-2 py-0.5 text-[10px] font-black rounded-md bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30">
                                                                        {{ __('⚠️ Needs Treatment') }}
                                                                    </span>
                                                                @elseif($cStatus === 'watch')
                                                                    <span class="px-2 py-0.5 text-[10px] font-black rounded-md bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30">
                                                                        {{ __('👁️ Watch & Monitor') }}
                                                                    </span>
                                                                @else
                                                                    <span class="px-2 py-0.5 text-[10px] font-black rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30">
                                                                        {{ __('✓ Existing Baseline') }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            @if(!empty($item['tooth_number_fdi']))
                                                                <button 
                                                                    type="button" 
                                                                    wire:click="openTooth3DModal('{{ $item['tooth_number_fdi'] }}')"
                                                                    class="text-[10px] text-cyan-600 dark:text-cyan-400 font-bold hover:underline">
                                                                    {{ __('Inspect 3D & Records →') }}
                                                                </button>
                                                            @endif
                                                        </div>

                                                        {{-- Detailed Clinical Metadata Tags --}}
                                                        @if(!empty($item['details']['clinical_details']))
                                                            <div class="mt-1.5 flex flex-wrap gap-1.5 text-[11px]">
                                                                @foreach($item['details']['clinical_details'] as $k => $v)
                                                                    @if(!empty($v))
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[10px]">
                                                                            <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ ucwords(str_replace('_', ' ', $k)) }}:</span>
                                                                            <span>{{ ucwords(str_replace('_', ' ', $v)) }}</span>
                                                                        </span>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif

                                                        @if(!empty($item['details']['surfaces']))
                                                            <p class="text-[11px] text-gray-500 mt-1">{{ __('Surfaces Involved:') }} <strong>{{ $item['details']['surfaces'] }}</strong></p>
                                                        @endif
                                                        @if(!empty($item['details']['notes']))
                                                            <p class="italic text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800/80 p-2 rounded border border-gray-100 dark:border-gray-800 mt-1">
                                                                &ldquo;{{ $item['details']['notes'] }}&rdquo;
                                                            </p>
                                                        @endif
                                                    @elseif($item['type'] === 'external')
                                                        @if(!empty($item['details']['notes']))
                                                            <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-800/80 p-2 rounded border border-gray-100 dark:border-gray-800">
                                                                &ldquo;{{ $item['details']['notes'] }}&rdquo;
                                                            </p>
                                                        @endif
                                                        @if(!empty($item['details']['logged_by']))
                                                            <p class="text-[10px] text-gray-400">{{ __('Recorded by:') }} {{ $item['details']['logged_by'] }}</p>
                                                        @endif
                                                        @if($clickHandler)
                                                            <button 
                                                                type="button" 
                                                                wire:click="{{ $clickHandler }}"
                                                                class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold hover:underline block mt-1">
                                                                {{ __('View Outside Treatment Record →') }}
                                                            </button>
                                                        @endif
                                                    @elseif($item['type'] === 'prescription')
                                                        @if(!empty($item['details']['frequency']))
                                                            <p>⏰ <strong class="text-gray-800 dark:text-gray-200">{{ __('Frequency:') }}</strong> {{ $item['details']['frequency'] }} ({{ $item['details']['duration'] ?? 'Standard' }})</p>
                                                        @endif
                                                        @if(!empty($item['details']['instructions']))
                                                            <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-800/80 p-2 rounded border border-gray-100 dark:border-gray-800">
                                                                {{ __('Instructions: “') }}{{ $item['details']['instructions'] }}&rdquo;
                                                            </p>
                                                        @endif
                                                        @if($clickHandler)
                                                            <button 
                                                                type="button" 
                                                                wire:click="{{ $clickHandler }}"
                                                                class="text-[10px] text-amber-600 dark:text-amber-400 font-bold hover:underline block mt-1">
                                                                {{ __('View Medication Details →') }}
                                                            </button>
                                                        @endif
                                                    @elseif($item['type'] === 'voice_note')
                                                        <div class="flex items-center justify-between">
                                                            <a href="{{ $item['details']['share_url'] }}" target="_blank" wire:click.stop class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-purple-600 text-white hover:bg-purple-500 shadow-xs transition-colors">
                                                                <x-heroicon-m-speaker-wave class="w-4 h-4" />
                                                                <span>{{ __('Listen Post-Op Audio') }}</span>
                                                            </a>
                                                            @if(!empty($item['details']['duration']))
                                                                <span class="text-xs text-gray-500 font-semibold">⏱️ {{ $item['details']['duration'] }}</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-12 text-gray-400 dark:text-gray-500 text-xs space-y-2">
                                <x-heroicon-o-funnel class="w-8 h-8 mx-auto text-gray-300 dark:text-gray-600" />
                                <p class="font-bold text-gray-700 dark:text-gray-300 text-sm">{{ __('No records match your active filters') }}</p>
                                <p class="text-gray-500 text-xs">{{ __('Try adjusting your type, tooth, doctor, or keyword search.') }}</p>
                                @if($hasActiveFilters)
                                    <button 
                                        type="button" 
                                        wire:click="resetTimelineFilters"
                                        class="mt-2 inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-950/40 rounded-lg hover:underline border border-primary-200 dark:border-primary-900">
                                        <x-heroicon-m-arrow-path class="w-3.5 h-3.5" />
                                        <span>{{ __('Reset All Filters') }}</span>
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- COLUMN 3: FUTURE ROADMAP & ALL TREATMENT PLANS --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm flex flex-col">
                <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <x-heroicon-o-map class="w-5 h-5 text-sky-500 shrink-0" />
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ __('Roadmap & Plans') }}</h4>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ __('Next visit & all clinical treatment plans') }}</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 shrink-0 whitespace-nowrap px-2 py-0.5 bg-gray-100 dark:bg-gray-800 rounded-full border border-gray-200 dark:border-gray-700">
                        {{ count($allPlans) }} {{ __('Plans') }}
                    </span>
                </div>

                <div class="p-4 flex-1 space-y-4 overflow-y-auto max-h-[620px]">
                    {{-- Next Upcoming Appointment Card --}}
                    @if($roadmap['next_appointment'])
                        @php
                            $apt = $roadmap['next_appointment'];
                            $diff = Carbon\Carbon::parse($apt->starts_at)->diffForHumans();
                        @endphp
                        <div class="p-3.5 rounded-lg border-2 border-sky-300 dark:border-sky-800 bg-sky-50/50 dark:bg-sky-950/20 cursor-pointer hover:border-sky-400 transition-colors"
                             wire:click="openVisitModal({{ $apt->id }})">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-800 dark:text-sky-300">
                                    {{ __('Next Appointment') }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-200 text-sky-900 dark:bg-sky-900 dark:text-sky-200">
                                    {{ $diff }}
                                </span>
                            </div>
                            <h5 class="mt-2 text-sm font-bold text-gray-900 dark:text-white">
                                {{ Carbon\Carbon::parse($apt->starts_at)->format('l, M d, Y - h:i A') }}
                            </h5>
                            <div class="mt-1.5 space-y-1 text-xs text-gray-600 dark:text-gray-400">
                                <p>{{ __('👨‍⚕️ Doctor:') }} <strong class="text-gray-800 dark:text-gray-200">{{ $apt->doctor?->name ?: 'Staff' }}</strong></p>
                                @if($apt->operatory)
                                    <p>{{ __('🚪 Room:') }} {{ $apt->operatory->name }}</p>
                                @endif
                                @if($apt->chief_complaint)
                                    <p class="italic">&ldquo;{{ $apt->chief_complaint }}&rdquo;</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-lg border border-dashed border-gray-200 dark:border-gray-800 bg-gray-50/30 dark:bg-gray-800/20 text-center text-xs text-gray-400 dark:text-gray-500">
                            <p>{{ __('No upcoming appointment scheduled.') }}</p>
                        </div>
                    @endif

                    {{-- All Treatment Plans Section --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                {{ __('Treatment Plans List (Click for details)') }}
                            </h5>
                        </div>

                        @forelse($allPlans as $plan)
                            @php
                                $statusColor = match($plan->status) {
                                    'completed' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200',
                                    'active', 'in_progress' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-200',
                                    'proposed' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200',
                                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300',
                                };
                                $totalProcs = 0;
                                foreach($plan->phases as $ph) {
                                    $totalProcs += $ph->procedures->count();
                                }
                            @endphp
                            <div class="p-3.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40 hover:border-primary-400 dark:hover:border-primary-600 transition-all cursor-pointer group"
                                 wire:click="openTreatmentPlanModal({{ $plan->id }})">
                                <div class="flex items-center justify-between gap-2">
                                    <h5 class="text-xs font-bold text-gray-900 dark:text-white group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors flex-1 min-w-0 truncate">
                                        {{ $plan->title }}
                                    </h5>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0 whitespace-nowrap {{ $statusColor }}">
                                        {{ $plan->status }}
                                    </span>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    <span class="min-w-0 truncate">{{ __('Doctor:') }} <strong class="text-gray-700 dark:text-gray-300">{{ $plan->doctor?->name ?: 'Doctor' }}</strong></span>
                                    <span class="shrink-0 whitespace-nowrap">{{ $plan->phases->count() }} {{ __('Phases •') }} {{ $totalProcs }} {{ __('Procs') }}</span>
                                </div>
                                @if($plan->total_cost)
                                    <div class="mt-2 pt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-[11px]">
                                        <span class="text-gray-400">{{ __('Total Cost:') }}</span>
                                        <strong class="text-emerald-600 dark:text-emerald-400">${{ number_format($plan->total_cost, 2) }}</strong>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="p-3 rounded-lg border border-dashed border-gray-200 dark:border-gray-800 bg-gray-50/30 dark:bg-gray-800/20 text-center text-xs text-gray-400 dark:text-gray-500">
                                <p>{{ __('No treatment plans recorded yet.') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. DETAIL POPUP MODALS --}}

        {{-- A. TREATMENT PLAN MODAL --}}
        @if($activeModal === 'plan' && !empty($modalData))
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-md flex items-center justify-center p-4" wire:click.self="closeModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150 flex flex-col max-h-[85vh]">
                    {{-- Premium Modal Header --}}
                    <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 45%, #0f172a 100%); color: #ffffff;" 
                         class="p-5 border-b border-slate-700/60 flex items-center justify-between text-white relative">
                        <div class="min-w-0 flex-1 mr-3">
                            <div class="flex items-center gap-2">
                                <h3 style="color: #ffffff;" class="text-base font-black tracking-tight truncate">
                                    {{ $modalData['title'] }}
                                </h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0 bg-teal-500/30 text-teal-200 border border-teal-500/50">
                                    {{ $modalData['status'] }}
                                </span>
                            </div>
                            <p style="color: rgba(203, 213, 225, 0.9);" class="text-xs mt-0.5 truncate">
                                {{ __('Supervising Doctor:') }} <strong style="color: #ffffff;">{{ $modalData['doctor'] }}</strong> {{ __('• Created:') }} {{ $modalData['created_at'] }}
                            </p>
                        </div>
                        <button type="button" wire:click="closeModal" class="shrink-0 text-gray-300 hover:text-white transition-colors p-1.5 rounded-lg hover:bg-white/10 cursor-pointer">
                            <x-heroicon-m-x-mark class="w-6 h-6" />
                        </button>
                    </div>

                    <div class="p-5 overflow-y-auto space-y-4 flex-1">
                        @if(!empty($modalData['phases']))
                            @foreach($modalData['phases'] as $phase)
                                <div class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/30">
                                    <div class="flex items-center justify-between pb-2 border-b border-gray-200/60 dark:border-gray-700/60">
                                        <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                            {{ $phase['name'] }}
                                        </h5>
                                        <span class="text-[10px] font-semibold text-gray-500 uppercase">{{ $phase['status'] }}</span>
                                    </div>

                                    <div class="mt-2.5 space-y-2">
                                        @forelse($phase['procedures'] as $proc)
                                            <div class="p-2.5 rounded-lg border border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 flex items-start justify-between gap-3">
                                                <div class="space-y-1">
                                                    <div class="flex items-center gap-2">
                                                        @if(!empty($proc['tooth_number_fdi']))
                                                            <button 
                                                                type="button" 
                                                                wire:click="openTooth3DModal('{{ $proc['tooth_number_fdi'] }}')"
                                                                class="px-2 py-0.5 text-xs font-bold rounded bg-primary-100 text-primary-800 dark:bg-primary-900 dark:text-primary-200 hover:bg-primary-200">
                                                                🦷 #{{ $proc['tooth_number_fdi'] }}
                                                            </button>
                                                        @endif
                                                        <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $proc['title'] }}</span>
                                                        @if(!empty($proc['code']))
                                                            <span class="text-[10px] font-mono text-gray-400">({{ $proc['code'] }})</span>
                                                        @endif
                                                    </div>
                                                    @if(!empty($proc['anesthetic']))
                                                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400">{{ __('💉 Anesthetic:') }} {{ $proc['anesthetic'] }}</p>
                                                    @endif
                                                    @if(!empty($proc['notes']))
                                                        <p class="text-[11px] text-gray-500 italic">&ldquo;{{ $proc['notes'] }}&rdquo;</p>
                                                    @endif
                                                </div>

                                                <div class="text-right shrink-0">
                                                    <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                                        {{ $proc['status'] }}
                                                    </span>
                                                    @if(!empty($proc['cost']))
                                                        <span class="block text-xs font-bold text-emerald-600 mt-1">${{ number_format($proc['cost'], 2) }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <p class="text-xs text-gray-400 italic">{{ __('No procedures recorded in this phase.') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-800/40">
                        @if(!empty($modalData['total_cost']))
                            <div>
                                <span class="text-xs text-gray-400">{{ __('Total Plan Cost:') }}</span>
                                <strong class="text-sm font-black text-emerald-600 ml-1">${{ number_format($modalData['total_cost'], 2) }}</strong>
                            </div>
                        @else
                            <div></div>
                        @endif
                        <button type="button" wire:click="closeModal" class="px-4 py-2 text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 rounded-xl transition-colors">
                            {{ __('Close Details') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- B. PROCEDURE DETAILS MODAL --}}
        @if($activeModal === 'procedure' && !empty($modalData))
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-md flex items-center justify-center p-4" wire:click.self="closeModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150 flex flex-col max-h-[90vh]">
                    {{-- Premium Modal Header --}}
                    <div style="background: linear-gradient(135deg, #022c22 0%, #064e3b 45%, #0f172a 100%); color: #ffffff;" 
                         class="p-5 border-b border-teal-700/50 flex items-center justify-between text-white relative">
                        <div class="flex items-center gap-3 min-w-0 flex-1 mr-3">
                            @if(!empty($modalData['tooth_number_fdi']))
                                <button 
                                    type="button" 
                                    wire:click="openTooth3DModal('{{ $modalData['tooth_number_fdi'] }}')"
                                    style="background: rgba(16, 185, 129, 0.25); border: 1px solid rgba(16, 185, 129, 0.4); color: #6ee7b7;"
                                    class="shrink-0 px-3 py-1.5 text-xs font-black font-mono rounded-xl hover:bg-emerald-500/40 flex items-center gap-1.5 transition-all shadow-xs cursor-pointer"
                                    title="{{ __('Inspect in 3D Odontogram') }}">
                                    <span>{{ __('🦷 Tooth #') }}{{ $modalData['tooth_number_fdi'] }}</span>
                                    <x-heroicon-m-sparkles class="w-3.5 h-3.5 text-amber-300" />
                                </button>
                            @else
                                <div class="shrink-0 w-9 h-9 rounded-xl bg-teal-500/20 border border-teal-500/40 flex items-center justify-center text-teal-300">
                                    <x-heroicon-o-shield-check class="w-5 h-5" />
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <h3 style="color: #ffffff;" class="text-base font-black tracking-tight truncate">
                                    {{ $modalData['title'] }}
                                </h3>
                                <p style="color: rgba(204, 251, 241, 0.85);" class="text-[11px] mt-0.5 truncate">
                                    {{ __('Procedure Record • Code:') }} <strong>{{ $modalData['code'] ?? 'Clinical' }}</strong> &bull; {{ is_object($modalData['category']) ? ($modalData['category']->name ?? 'Operative Procedure') : (is_array($modalData['category']) ? ($modalData['category']['name'] ?? 'Operative Procedure') : ($modalData['category'] ?? 'Operative Procedure')) }}
                                </p>
                            </div>
                        </div>

                        <button 
                            type="button" 
                            wire:click="closeModal" 
                            class="shrink-0 text-gray-300 hover:text-white transition-colors p-1.5 rounded-lg hover:bg-white/10 cursor-pointer">
                            <x-heroicon-m-x-mark class="w-6 h-6" />
                        </button>
                    </div>

                    {{-- Modal Body --}}
                    <div class="p-5 overflow-y-auto space-y-4 text-xs text-gray-800 dark:text-gray-200 flex-1">
                        {{-- Executive Status & Doctor Grid --}}
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.625rem;">
                            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80">
                                <span class="text-[10px] text-gray-400 dark:text-gray-500 uppercase font-black block">{{ __('Status') }}</span>
                                @php
                                    $st = strtolower($modalData['status'] ?? 'completed');
                                    $stClass = match($st) {
                                        'completed', 'executed' => 'text-emerald-700 bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-300',
                                        'planned', 'scheduled' => 'text-sky-700 bg-sky-100 dark:bg-sky-950/60 dark:text-sky-300 border-sky-300',
                                        'in_progress' => 'text-amber-700 bg-amber-100 dark:bg-amber-950/60 dark:text-amber-300 border-amber-300',
                                        default => 'text-gray-700 bg-gray-100 dark:bg-gray-800 dark:text-gray-300 border-gray-300',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 mt-1 rounded-md text-[10px] font-black uppercase border {{ $stClass }}">
                                    {{ $modalData['status'] }}
                                </span>
                            </div>

                            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80">
                                <span class="text-[10px] text-gray-400 dark:text-gray-500 uppercase font-black block">{{ __('Attending Doctor') }}</span>
                                <strong class="text-xs font-bold text-gray-900 dark:text-white mt-1 block truncate">
                                    👨‍⚕️ {{ $modalData['doctor'] }}
                                </strong>
                            </div>

                            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80">
                                <span class="text-[10px] text-gray-400 dark:text-gray-500 uppercase font-black block">{{ __('Completed / Date') }}</span>
                                <span class="text-xs font-semibold text-gray-900 dark:text-gray-100 mt-1 block">
                                    📅 {{ $modalData['completed_at'] ?: 'Scheduled' }}
                                </span>
                            </div>

                            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80">
                                <span class="text-[10px] text-gray-400 dark:text-gray-500 uppercase font-black block">{{ __('Treatment Plan') }}</span>
                                <span class="text-xs font-semibold text-gray-900 dark:text-gray-100 mt-1 block truncate" title="{{ $modalData['plan_title'] ?? 'Direct Procedure' }}">
                                    📋 {{ $modalData['plan_title'] ?: 'Direct Procedure' }}
                                </span>
                            </div>
                        </div>

                        {{-- Surgical & Clinical Protocol Cards --}}
                        <div class="space-y-2.5">
                            @if(!empty($modalData['anesthetic_agent']))
                                <div class="p-3.5 rounded-xl bg-emerald-50/90 dark:bg-emerald-950/20 border border-emerald-300 dark:border-emerald-900/60">
                                    <div class="flex items-center gap-1.5 mb-1 text-emerald-800 dark:text-emerald-300 font-bold">
                                        <span>💉</span>
                                        <span class="uppercase tracking-wider text-[11px]">{{ __('Local Anesthesia Protocol') }}</span>
                                    </div>
                                    <p class="text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $modalData['anesthetic_agent'] }}
                                        @if(!empty($modalData['anesthetic_dosage']))
                                            <span class="text-emerald-700 dark:text-emerald-400 font-bold">({{ $modalData['anesthetic_dosage'] }})</span>
                                        @endif
                                        @if(!empty($modalData['anesthetic_technique']))
                                            <span class="text-gray-600 dark:text-gray-400">&bull; {{ $modalData['anesthetic_technique'] }}</span>
                                        @endif
                                    </p>
                                </div>
                            @endif

                            @if(!empty($modalData['materials_used']))
                                <div class="p-3.5 rounded-xl bg-sky-50/90 dark:bg-sky-950/20 border border-sky-300 dark:border-sky-900/60">
                                    <div class="flex items-center gap-1.5 mb-1 text-sky-800 dark:text-sky-300 font-bold">
                                        <span>🧪</span>
                                        <span class="uppercase tracking-wider text-[11px]">{{ __('Clinical Materials & Biomaterials Applied') }}</span>
                                    </div>
                                    <p class="text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $modalData['materials_used'] }}
                                    </p>
                                </div>
                            @endif

                            @if(!empty($modalData['tools_used']))
                                <div class="p-3.5 rounded-xl bg-purple-50/90 dark:bg-purple-950/20 border border-purple-300 dark:border-purple-900/60">
                                    <div class="flex items-center gap-1.5 mb-1 text-purple-800 dark:text-purple-300 font-bold">
                                        <span>🛠️</span>
                                        <span class="uppercase tracking-wider text-[11px]">{{ __('Instruments & Handpieces') }}</span>
                                    </div>
                                    <p class="text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $modalData['tools_used'] }}
                                    </p>
                                </div>
                            @endif

                            @if(!empty($modalData['hemostasis']))
                                <div class="p-3 rounded-xl bg-teal-50 dark:bg-teal-950/20 border border-teal-300 dark:border-teal-900/60 flex items-center gap-2 text-teal-800 dark:text-teal-300 font-bold">
                                    <span class="text-base">✨</span>
                                    <span>{{ $modalData['hemostasis'] }}</span>
                                </div>
                            @endif

                            @if(!empty($modalData['notes']))
                                <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-300 dark:border-gray-700">
                                    <strong class="text-[11px] text-gray-600 dark:text-gray-400 uppercase tracking-wider block mb-1">{{ __('Chairside Observations & Operative Notes') }}</strong>
                                    <p class="text-xs text-gray-800 dark:text-gray-200 italic leading-relaxed">
                                        &ldquo;{{ $modalData['notes'] }}&rdquo;
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="p-4 border-t border-gray-200 dark:border-gray-800 flex items-center justify-between bg-gray-50 dark:bg-gray-800/50">
                        @if(!empty($modalData['tooth_number_fdi']))
                            <button 
                                type="button" 
                                wire:click="openTooth3DModal('{{ $modalData['tooth_number_fdi'] }}')"
                                style="background-color: #0d9488; color: #ffffff;"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold active:scale-95 rounded-xl shadow-md transition-all cursor-pointer hover:opacity-90">
                                <x-heroicon-m-sparkles class="w-4 h-4 text-amber-300" />
                                <span>{{ __('Inspect Tooth #') }}{{ $modalData['tooth_number_fdi'] }} {{ __('in 3D') }}</span>
                            </button>
                        @else
                            <div></div>
                        @endif

                        <button 
                            type="button" 
                            wire:click="closeModal" 
                            style="background-color: #475569; color: #ffffff;"
                            class="px-5 py-2 text-xs font-bold rounded-xl transition-all cursor-pointer hover:opacity-90">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- C. PRESCRIPTION DETAILS MODAL --}}
        @if($activeModal === 'prescription' && !empty($modalData))
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-md flex items-center justify-center p-4" wire:click.self="closeModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-xl w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150">
                    {{-- Premium Modal Header --}}
                    <div style="background: linear-gradient(135deg, #451a03 0%, #78350f 45%, #0f172a 100%); color: #ffffff;" 
                         class="p-5 border-b border-amber-900/60 flex items-center justify-between text-white relative">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1 mr-3">
                            <div class="w-8 h-8 rounded-lg bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-300 shrink-0">
                                <x-heroicon-o-document-text class="w-5 h-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 style="color: #ffffff;" class="text-base font-black tracking-tight truncate">
                                    {{ __('Prescription Record •') }} {{ $modalData['issue_date'] }}
                                </h3>
                                <p style="color: rgba(254, 243, 199, 0.85);" class="text-xs truncate">
                                    {{ __('Prescribing Doctor:') }} <strong>{{ $modalData['doctor'] }}</strong>
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeModal" class="shrink-0 text-gray-300 hover:text-white transition-colors p-1.5 rounded-lg hover:bg-white/10 cursor-pointer">
                            <x-heroicon-m-x-mark class="w-6 h-6" />
                        </button>
                    </div>

                    <div class="p-5 space-y-4 text-xs text-gray-700 dark:text-gray-300">
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <span>{{ __('Prescribing Doctor:') }} <strong class="text-gray-900 dark:text-white">{{ $modalData['doctor'] }}</strong></span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 uppercase">
                                {{ $modalData['status'] }}
                            </span>
                        </div>

                        <div>
                            <strong class="text-xs font-bold text-gray-900 dark:text-white block mb-2">{{ __('Medications Schedule') }}</strong>
                            <div class="space-y-2">
                                @forelse($modalData['medications'] as $med)
                                    <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                                        <div class="font-bold text-gray-900 dark:text-white text-xs">
                                            {{ is_array($med) ? ($med['name'] ?? 'Medication') : $med }}
                                        </div>
                                        @if(is_array($med))
                                            <div class="text-[11px] text-gray-500 mt-1 space-y-0.5">
                                                @if(!empty($med['dosage'])) <div>{{ __('Dosage:') }} <strong>{{ $med['dosage'] }}</strong></div> @endif
                                                @if(!empty($med['frequency'])) <div>{{ __('Frequency:') }} <strong>{{ $med['frequency'] }}</strong></div> @endif
                                                @if(!empty($med['duration'])) <div>{{ __('Duration:') }} <strong>{{ $med['duration'] }}</strong></div> @endif
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic">{{ __('No specific medications itemized.') }}</p>
                                @endforelse
                            </div>
                        </div>

                        @if(!empty($modalData['instructions']))
                            <div>
                                <strong class="text-xs font-bold text-gray-900 dark:text-white block mb-1">{{ __('Doctor Instructions') }}</strong>
                                <p class="p-3 rounded-lg bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/50 text-amber-900 dark:text-amber-200">
                                    {{ $modalData['instructions'] }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end bg-gray-50/50 dark:bg-gray-800/40">
                        <button type="button" wire:click="closeModal" class="px-4 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 rounded-xl transition-colors">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- D. EXTERNAL TREATMENT DETAILS MODAL --}}
        @if($activeModal === 'external' && !empty($modalData))
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-md flex items-center justify-center p-4" wire:click.self="closeModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150">
                    {{-- Premium Modal Header --}}
                    <div style="background: linear-gradient(135deg, #1e1b4b 0%, #3730a3 45%, #0f172a 100%); color: #ffffff;" 
                         class="p-5 border-b border-indigo-900/60 flex items-center justify-between text-white relative">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1 mr-3">
                            @if(!empty($modalData['tooth_number_fdi']))
                                <button 
                                    type="button" 
                                    wire:click="openTooth3DModal('{{ $modalData['tooth_number_fdi'] }}')"
                                    style="background: rgba(99, 102, 241, 0.25); border: 1px solid rgba(99, 102, 241, 0.4); color: #c7d2fe;"
                                    class="shrink-0 px-2.5 py-1 text-xs font-bold rounded-lg hover:bg-indigo-500/40 flex items-center gap-1 transition-all cursor-pointer"
                                    title="{{ __('Focus in 3D Odontogram') }}">
                                    <span>🦷 #{{ $modalData['tooth_number_fdi'] }}</span>
                                    <x-heroicon-m-sparkles class="w-3.5 h-3.5 text-amber-300" />
                                </button>
                            @else
                                <div class="shrink-0 w-8 h-8 rounded-lg bg-indigo-500/20 border border-indigo-500/40 flex items-center justify-center text-indigo-300">
                                    <x-heroicon-o-building-office-2 class="w-5 h-5" />
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <h3 style="color: #ffffff;" class="text-base font-black tracking-tight truncate">
                                    {{ $modalData['procedure_title'] }}
                                </h3>
                                <p style="color: rgba(224, 231, 255, 0.85);" class="text-xs truncate">
                                    {{ __('External Dental Procedure • Year:') }} {{ $modalData['performed_year'] ?: 'Historical' }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeModal" class="shrink-0 text-gray-300 hover:text-white transition-colors p-1.5 rounded-lg hover:bg-white/10 cursor-pointer">
                            <x-heroicon-m-x-mark class="w-6 h-6" />
                        </button>
                    </div>

                    <div class="p-5 space-y-3.5 text-xs text-gray-700 dark:text-gray-300">
                        <div class="space-y-1 text-xs">
                            <div class="flex items-center justify-between py-1 border-b border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400">{{ __('Performed Year:') }}</span>
                                <strong>{{ $modalData['performed_year'] ?: 'Not Specified' }}</strong>
                            </div>
                            <div class="flex items-center justify-between py-1 border-b border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400">{{ __('External Clinic / Doctor:') }}</span>
                                <strong>{{ $modalData['clinic_or_doctor_name'] ?: 'Not Specified' }}</strong>
                            </div>
                            <div class="flex items-center justify-between py-1 border-b border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400">{{ __('Logged By Staff:') }}</span>
                                <strong>{{ $modalData['created_by'] }} ({{ $modalData['created_at'] }})</strong>
                            </div>
                        </div>

                        @if(!empty($modalData['notes']))
                            <div>
                                <strong class="text-gray-500 block mb-1">{{ __('Clinical Observations & Margin Fit') }}</strong>
                                <p class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800 italic">
                                    &ldquo;{{ $modalData['notes'] }}&rdquo;
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-800/40">
                        @if(!empty($modalData['tooth_number_fdi']))
                            <button 
                                type="button" 
                                wire:click="openTooth3DModal('{{ $modalData['tooth_number_fdi'] }}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 rounded-xl transition-colors">
                                <x-heroicon-m-sparkles class="w-4 h-4" />
                                <span>{{ __('Inspect in 3D Model') }}</span>
                            </button>
                        @else
                            <div></div>
                        @endif
                        <button type="button" wire:click="closeModal" class="px-4 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 rounded-xl transition-colors">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- E. CLINIC VISIT DETAILS MODAL --}}
        @if($activeModal === 'visit' && !empty($modalData))
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-md flex items-center justify-center p-4" wire:click.self="closeModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150">
                    {{-- Premium Modal Header --}}
                    <div style="background: linear-gradient(135deg, #082f49 0%, #0369a1 45%, #0f172a 100%); color: #ffffff;" 
                         class="p-5 border-b border-sky-900/60 flex items-center justify-between text-white relative">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1 mr-3">
                            <div class="w-8 h-8 rounded-lg bg-sky-500/20 border border-sky-500/40 flex items-center justify-center text-sky-300 shrink-0">
                                <x-heroicon-o-calendar-days class="w-5 h-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 style="color: #ffffff;" class="text-base font-black tracking-tight truncate">
                                    {{ __('Clinic Visit •') }} {{ $modalData['type'] }}
                                </h3>
                                <p style="color: rgba(224, 242, 254, 0.85);" class="text-xs truncate">
                                    {{ $modalData['starts_at'] }} {{ __('• Dr.') }} {{ $modalData['doctor'] }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeModal" class="shrink-0 text-gray-300 hover:text-white transition-colors p-1.5 rounded-lg hover:bg-white/10 cursor-pointer">
                            <x-heroicon-m-x-mark class="w-6 h-6" />
                        </button>
                    </div>

                    <div class="p-5 space-y-3 text-xs text-gray-700 dark:text-gray-300">
                        <div class="p-3 rounded-xl bg-sky-50/60 dark:bg-sky-950/20 border border-sky-100 dark:border-sky-900/50 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">{{ __('Date & Time:') }}</span>
                                <strong>{{ $modalData['starts_at'] }}</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">{{ __('Doctor:') }}</span>
                                <strong>{{ $modalData['doctor'] }}</strong>
                            </div>
                            @if(!empty($modalData['operatory']))
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">{{ __('Operatory:') }}</span>
                                    <strong>{{ $modalData['operatory'] }}</strong>
                                </div>
                            @endif
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">{{ __('Status:') }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-sky-200 text-sky-900 dark:bg-sky-900 dark:text-sky-200">{{ $modalData['status'] }}</span>
                            </div>
                        </div>

                        @if(!empty($modalData['chief_complaint']))
                            <div>
                                <strong class="text-gray-500 block mb-1">{{ __('Chief Complaint') }}</strong>
                                <p class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800 italic">
                                    &ldquo;{{ $modalData['chief_complaint'] }}&rdquo;
                                </p>
                            </div>
                        @endif

                        @if(!empty($modalData['notes']))
                            <div>
                                <strong class="text-gray-500 block mb-1">{{ __('Doctor Visit Notes') }}</strong>
                                <p class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800">
                                    {{ $modalData['notes'] }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end bg-gray-50/50 dark:bg-gray-800/40">
                        <button type="button" wire:click="closeModal" class="px-4 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 rounded-xl transition-colors">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- F. 3D TOOTH FOCUS MODAL --}}
        @if($activeModal === 'tooth_3d' && !empty($modalData))
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-md flex items-center justify-center p-4" wire:click.self="closeModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150 flex flex-col max-h-[90vh]">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gradient-to-r from-slate-900 to-indigo-950 text-white">
                        <div class="flex items-center gap-3">
                            <span class="px-3 py-1 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-sm font-black font-mono">
                                {{ __('🦷 Tooth #') }}{{ $modalData['tooth'] }}
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-white">
                                    {{ __('3D Tooth Inspection & Clinical Record') }}
                                </h3>
                                <p class="text-[11px] text-indigo-200/80">
                                    {{ __('Cross-referenced with 3D anatomical odontogram') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a 
                                href="{{ route('patient.odontogram', $record?->id ?? 1) }}?tooth={{ $modalData['tooth'] }}&isolate=1" 
                                target="_blank"
                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 rounded-xl transition-colors shadow-sm">
                                <x-heroicon-m-arrows-pointing-out class="w-3.5 h-3.5" />
                                <span>{{ __('Fullscreen 3D') }}</span>
                            </a>
                            <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-white p-1">
                                <x-heroicon-m-x-mark class="w-6 h-6" />
                            </button>
                        </div>
                    </div>

                    <div class="p-5 overflow-y-auto space-y-4 flex-1">
                        {{-- 3D Odontogram Viewport Focused on this Tooth (On-Demand Loading to Prevent Lag) --}}
                        <div x-data="{ show3D: false }" class="w-full rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 bg-slate-950 relative shadow-inner">
                            <div x-show="!show3D" class="h-44 flex flex-col items-center justify-center p-6 text-center bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white">
                                <span class="text-3xl mb-1.5">🦷</span>
                                <h4 class="text-sm font-bold text-white mb-0.5">{{ __('Tooth #') }}{{ $modalData['tooth'] }} {{ __('3D Anatomical Inspection') }}</h4>
                                <p class="text-xs text-indigo-200/80 mb-3 max-w-md">{{ __('Load the real-time WebGL 3D Odontogram to isolate and inspect tooth surfaces.') }}</p>
                                <div class="flex items-center gap-2">
                                    <button 
                                        type="button" 
                                        @click="show3D = true"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 rounded-xl transition-all shadow-md active:scale-95 cursor-pointer">
                                        <x-heroicon-m-sparkles class="w-4 h-4 text-amber-300" />
                                        <span>{{ __('Load 3D Interactive Viewport') }}</span>
                                    </button>
                                    <a 
                                        href="{{ route('patient.odontogram', $record?->id ?? 1) }}?tooth={{ $modalData['tooth'] }}&isolate=1" 
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-gray-300 hover:text-white bg-white/10 hover:bg-white/20 rounded-xl transition-all">
                                        <x-heroicon-m-arrows-pointing-out class="w-3.5 h-3.5" />
                                        <span>{{ __('Fullscreen') }}</span>
                                    </a>
                                </div>
                            </div>
                            <div x-show="show3D" x-cloak class="h-80 w-full relative">
                                <template x-if="show3D">
                                    <iframe 
                                        src="{{ route('patient.odontogram', $record?->id ?? 1) }}?tooth={{ $modalData['tooth'] }}&isolate=1&dark=1"
                                        class="w-full h-full border-none"
                                        allowfullscreen>
                                    </iframe>
                                </template>
                            </div>
                        </div>

                        {{-- Quick 1-Click Tooth Condition Marker (Crown, Implant, RCT, Caries, etc.) --}}
                        <div class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-800/60 shadow-xs">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <x-heroicon-m-sparkles class="w-4 h-4 text-amber-500" />
                                    <span>{{ __('Quick Mark / Change Condition') }}</span>
                                </span>
                                <span class="text-[10px] text-gray-500 dark:text-gray-400">
                                    {{ __('Dual-syncs to 3D Odontogram & Medical History') }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @php
                                    $currCond = $modalData['condition_raw'] ?? 'healthy';
                                    $condOptions = [
                                        ['key' => 'crown', 'label' => 'Crown', 'icon' => '👑', 'bg' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-300 dark:border-amber-800', 'active' => 'ring-2 ring-amber-600 bg-amber-600 text-white dark:bg-amber-600 dark:text-white font-black shadow-md shadow-amber-600/30'],
                                        ['key' => 'root_canal', 'label' => 'Root Canal', 'icon' => '⚡', 'bg' => 'bg-purple-500/10 text-purple-700 dark:text-purple-300 border-purple-300 dark:border-purple-800', 'active' => 'ring-2 ring-purple-600 bg-purple-600 text-white dark:bg-purple-600 dark:text-white font-black shadow-md shadow-purple-600/30'],
                                        ['key' => 'active_caries', 'label' => 'Caries', 'icon' => '🔴', 'bg' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-300 dark:border-rose-800', 'active' => 'ring-2 ring-rose-600 bg-rose-600 text-white dark:bg-rose-600 dark:text-rose-300 font-black shadow-md shadow-rose-600/30'],
                                        ['key' => 'implant', 'label' => 'Implant', 'icon' => '🔩', 'bg' => 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300 border-cyan-300 dark:border-cyan-800', 'active' => 'ring-2 ring-cyan-600 bg-cyan-600 text-white dark:bg-cyan-600 dark:text-white font-black shadow-md shadow-cyan-600/30'],
                                        ['key' => 'composite_filled', 'label' => 'Composite', 'icon' => '🔵', 'bg' => 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-800', 'active' => 'ring-2 ring-blue-600 bg-blue-600 text-white dark:bg-blue-600 dark:text-white font-black shadow-md shadow-blue-600/30'],
                                        ['key' => 'missing', 'label' => 'Missing', 'icon' => '⚪', 'bg' => 'bg-slate-500/10 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-800', 'active' => 'ring-2 ring-slate-600 bg-slate-600 text-white dark:bg-slate-600 dark:text-white font-black shadow-md shadow-slate-600/30'],
                                        ['key' => 'healthy', 'label' => 'Sound / Intact', 'icon' => '🟢', 'bg' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-800', 'active' => 'ring-2 ring-emerald-600 bg-emerald-600 text-white dark:bg-emerald-600 dark:text-white font-black shadow-md shadow-emerald-600/30'],
                                        ['key' => 'custom', 'label' => 'Custom', 'icon' => '📝', 'bg' => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-300 dark:border-indigo-800', 'active' => 'ring-2 ring-indigo-600 bg-indigo-600 text-white dark:bg-indigo-600 dark:text-white font-black shadow-md shadow-indigo-600/30'],
                                    ];
                                @endphp
                                @foreach($condOptions as $opt)
                                    @php $isSelected = ($currCond === $opt['key']); @endphp
                                    <button 
                                        type="button"
                                        wire:click="updateToothCondition('{{ $modalData['tooth'] }}', '{{ $opt['key'] }}')"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 text-xs rounded-xl border transition-all active:scale-95 shadow-xs
                                            {{ $isSelected ? $opt['active'] : ($opt['bg'] . ' hover:bg-white dark:hover:bg-gray-700') }}">
                                        <span>{{ $opt['icon'] }}</span>
                                        <span>{{ $opt['label'] }}</span>
                                        @if($isSelected)
                                            <span class="text-[10px] ml-0.5 font-black">✓</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Doctor's Deep Clinical Details & Treatment Planning Inspector --}}
                        <div class="p-4 rounded-xl border border-indigo-200 dark:border-indigo-900/60 bg-gradient-to-br from-indigo-50/50 via-white to-purple-50/30 dark:from-indigo-950/20 dark:via-gray-900 dark:to-purple-950/20 shadow-xs space-y-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="p-1.5 rounded-lg bg-indigo-600 text-white text-xs">🔬</span>
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                            {{ __('Clinical Detail Inspector & Treatment Decision') }}
                                        </h4>
                                        <p class="text-[10px] text-gray-500">{{ __('Specify pathology depth, class, materials, and treatment plan billing status') }}</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300">
                                    {{ __('Doctor Spec') }}
                                </span>
                            </div>

                            {{-- 1. Clinical Status Selector: Existing vs Needs Treatment vs Watch --}}
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                    {{ __('1. Clinical Status / Action Required:') }}
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all {{ $detailStatus === 'existing' ? 'bg-emerald-50 border-emerald-500 dark:bg-emerald-950/40 dark:border-emerald-500' : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}">
                                        <input type="radio" wire:model.live="detailStatus" value="existing" class="text-emerald-600 focus:ring-emerald-500">
                                        <div class="text-xs">
                                            <div class="font-bold text-emerald-800 dark:text-emerald-300">{{ __('✓ Existing in Mouth') }}</div>
                                            <div class="text-[10px] text-gray-500">{{ __('Past baseline, not billed') }}</div>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all {{ $detailStatus === 'needs_treatment' ? 'bg-rose-50 border-rose-500 dark:bg-rose-950/40 dark:border-rose-500' : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}">
                                        <input type="radio" wire:model.live="detailStatus" value="needs_treatment" class="text-rose-600 focus:ring-rose-500">
                                        <div class="text-xs">
                                            <div class="font-bold text-rose-800 dark:text-rose-300">{{ __('⚠️ Needs Treatment') }}</div>
                                            <div class="text-[10px] text-gray-500">{{ __('Add to Treatment Plan') }}</div>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all {{ $detailStatus === 'watch' ? 'bg-amber-50 border-amber-500 dark:bg-amber-950/40 dark:border-amber-500' : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}">
                                        <input type="radio" wire:model.live="detailStatus" value="watch" class="text-amber-600 focus:ring-amber-500">
                                        <div class="text-xs">
                                            <div class="font-bold text-amber-800 dark:text-amber-300">{{ __('👁️ Watch & Monitor') }}</div>
                                            <div class="text-[10px] text-gray-500">{{ __('Review next recall') }}</div>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- 2. Disease-Specific Clinical Parameters --}}
                            <div class="pt-2 border-t border-gray-200/60 dark:border-gray-800 space-y-3">
                                {{-- CARIES DETAILS --}}
                                @if($detailCondition === 'active_caries')
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Caries Depth (ICDAS / Radiographic)') }}</label>
                                            <select wire:model="cariesDepth" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Depth...') }}</option>
                                                <option value="D1_enamel">{{ __('D1 - Enamel Only') }}</option>
                                                <option value="D2_dentin">{{ __('D2 - Dentin Shallow') }}</option>
                                                <option value="D3_deep_pulp">{{ __('D3 - Deep / Near Pulp') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('G.V. Black Classification') }}</label>
                                            <select wire:model="cariesClass" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Class...') }}</option>
                                                <option value="class_1">{{ __('Class I (Occlusal / Pits)') }}</option>
                                                <option value="class_2">{{ __('Class II (Proximal Posterior)') }}</option>
                                                <option value="class_3">{{ __('Class III (Proximal Anterior)') }}</option>
                                                <option value="class_4">{{ __('Class IV (Incisal Angle)') }}</option>
                                                <option value="class_5">{{ __('Class V (Cervical / Gumline)') }}</option>
                                                <option value="class_6">{{ __('Class VI (Cusp Tips)') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Caries Activity') }}</label>
                                            <select wire:model="cariesActivity" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Activity...') }}</option>
                                                <option value="active">{{ __('Active Soft (Rapid)') }}</option>
                                                <option value="arrested">{{ __('Arrested Hard (Inactive)') }}</option>
                                                <option value="secondary_recurrent">{{ __('Secondary Recurrent') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                @elseif($detailCondition === 'root_canal')
                                    {{-- ENDODONTIC DETAILS --}}
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Pulpal Diagnosis') }}</label>
                                            <select wire:model="pulpDiagnosis" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Pulp Status...') }}</option>
                                                <option value="normal">{{ __('Normal Pulp') }}</option>
                                                <option value="reversible_pulpitis">{{ __('Reversible Pulpitis') }}</option>
                                                <option value="symptomatic_irreversible">{{ __('Symptomatic Irreversible Pulpitis') }}</option>
                                                <option value="asymptomatic_irreversible">{{ __('Asymptomatic Irreversible Pulpitis') }}</option>
                                                <option value="necrosis">{{ __('Pulp Necrosis') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Periapical Status') }}</label>
                                            <select wire:model="periapicalDiagnosis" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Periapical...') }}</option>
                                                <option value="normal">{{ __('Normal Apical Tissues') }}</option>
                                                <option value="symptomatic_periodontitis">{{ __('Symptomatic Apical Periodontitis') }}</option>
                                                <option value="asymptomatic_periodontitis">{{ __('Asymptomatic Apical Periodontitis') }}</option>
                                                <option value="acute_abscess">{{ __('Acute Apical Abscess') }}</option>
                                                <option value="chronic_abscess">{{ __('Chronic Apical Abscess') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Root Canals Count') }}</label>
                                            <select wire:model="canalsCount" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Canals...') }}</option>
                                                <option value="1">{{ __('1 Canal (Anterior / Pre)') }}</option>
                                                <option value="2">{{ __('2 Canals') }}</option>
                                                <option value="3">{{ __('3 Canals (Molar)') }}</option>
                                                <option value="4">{{ __('4 Canals (MB2, etc.)') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                @elseif($detailCondition === 'crown')
                                    {{-- CROWN DETAILS --}}
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Prosthetic Material') }}</label>
                                            <select wire:model="crownMaterial" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Material...') }}</option>
                                                <option value="zirconia">{{ __('Monolithic Zirconia') }}</option>
                                                <option value="layered_zirconia">{{ __('Layered Aesthetic Zirconia') }}</option>
                                                <option value="emax">{{ __('E-Max (Lithium Disilicate)') }}</option>
                                                <option value="pfm">{{ __('PFM (Porcelain Fused to Metal)') }}</option>
                                                <option value="gold">{{ __('Full Cast Gold') }}</option>
                                                <option value="temporary">{{ __('PMMA Temporary') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Crown Margin Fit') }}</label>
                                            <select wire:model="crownMarginFit" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Fit...') }}</option>
                                                <option value="intact">{{ __('Intact / Well Adapted') }}</option>
                                                <option value="overhang">{{ __('Marginal Overhang') }}</option>
                                                <option value="defective_open">{{ __('Open Margin / Defective') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                @elseif($detailCondition === 'implant')
                                    {{-- IMPLANT DETAILS --}}
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Implant System') }}</label>
                                            <input type="text" wire:model="implantBrand" placeholder="{{ __('e.g. Straumann, Osstem') }}" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Diameter (mm)') }}</label>
                                            <select wire:model="implantDiameter" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Dia...') }}</option>
                                                <option value="3.0mm">{{ __('3.0 mm (Narrow)') }}</option>
                                                <option value="3.5mm">{{ __('3.5 mm') }}</option>
                                                <option value="4.0mm">{{ __('4.0 mm (Regular)') }}</option>
                                                <option value="4.5mm">{{ __('4.5 mm') }}</option>
                                                <option value="5.0mm">{{ __('5.0 mm (Wide)') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Length (mm)') }}</label>
                                            <select wire:model="implantLength" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">{{ __('Select Length...') }}</option>
                                                <option value="8mm">{{ __('8.0 mm') }}</option>
                                                <option value="10mm">{{ __('10.0 mm') }}</option>
                                                <option value="11.5mm">{{ __('11.5 mm') }}</option>
                                                <option value="13mm">{{ __('13.0 mm') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Bone Graft') }}</label>
                                            <select wire:model="implantBoneGraft" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="none">{{ __('None') }}</option>
                                                <option value="sinus_lift">{{ __('Sinus Lift') }}</option>
                                                <option value="gbr">{{ __('GBR Bone Graft') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                @endif

                                {{-- Doctor's Clinical Notes --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">{{ __('Doctor\'s Clinical Notes for Tooth #') }}{{ $modalData['tooth'] }}</label>
                                    <textarea wire:model="detailNotes" rows="2" placeholder="{{ __('e.g. Sensitivity to cold, asymptomatic on percussion, patient prefers tooth-colored restoration.') }}" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800"></textarea>
                                </div>

                                {{-- 3. Procedure Linking & Price Schedule (when Needs Treatment) --}}
                                @if($detailStatus === 'needs_treatment')
                                    <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 space-y-2">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                                                <span>🏷️</span>
                                                <span>{{ __('Proposed Procedure from Clinic Fee Schedule') }}</span>
                                            </span>
                                            <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-bold">
                                                {{ __('Custom Pricing Active') }}
                                            </span>
                                        </div>
                                        <select wire:model.live="detailProcedureId" class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-800 font-medium">
                                            <option value="">{{ __('-- Auto-select matching procedure from catalog --') }}</option>
                                            @foreach($modalData['procedure_catalog'] ?? [] as $code)
                                                <option value="{{ $code->id }}">
                                                    [{{ $code->code }}] {{ $code->title }} — {{ \App\Services\CurrencyHelper::format($code->standard_fee) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                {{-- Submit Button --}}
                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <button 
                                        type="button" 
                                        wire:click="saveDetailedToothRecord('{{ $modalData['tooth'] }}')"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold rounded-xl text-white shadow-md active:scale-95 transition-all cursor-pointer {{ $detailStatus === 'needs_treatment' ? 'bg-rose-600 hover:bg-rose-500 shadow-rose-600/30' : ($detailStatus === 'watch' ? 'bg-amber-600 hover:bg-amber-500 shadow-amber-600/30' : 'bg-emerald-600 hover:bg-emerald-500 shadow-emerald-600/30') }}">
                                        <x-heroicon-m-check class="w-4 h-4" />
                                        <span>
                                            @if($detailStatus === 'needs_treatment')
                                                {{ __('Save Details & Add to Treatment Plan') }}
                                            @elseif($detailStatus === 'watch')
                                                {{ __('Save to 360 History (Watch / Recall)') }}
                                            @else
                                                {{ __('Save Baseline Finding to 360 History') }}
                                            @endif
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Active 3D Anatomical Condition & Findings Banner --}}
                        @if(!empty($modalData['current_condition']) && ($modalData['condition_raw'] ?? '') !== 'healthy')
                            <div class="p-3.5 rounded-xl border border-cyan-300 dark:border-cyan-800 bg-cyan-50/70 dark:bg-cyan-950/30 flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-lg text-xs font-black uppercase tracking-tight bg-cyan-200 text-cyan-900 dark:bg-cyan-900 dark:text-cyan-200 shadow-xs">
                                            {{ $modalData['current_condition'] }}
                                        </span>
                                        <span class="text-xs font-bold text-gray-900 dark:text-white">{{ __('Active Condition Documented in 3D Model') }}</span>
                                    </div>
                                    @if(!empty($modalData['surfaces']))
                                        <div class="mt-1.5 text-xs text-gray-600 dark:text-gray-300">
                                            {{ __('Surfaces:') }} <strong>{{ is_array($modalData['surfaces']) ? implode(', ', $modalData['surfaces']) : $modalData['surfaces'] }}</strong>
                                        </div>
                                    @endif
                                    @if(!empty($modalData['tooth_notes']))
                                        <p class="mt-1 text-xs text-gray-700 dark:text-gray-300 italic">&ldquo;{{ $modalData['tooth_notes'] }}&rdquo;</p>
                                    @endif
                                </div>
                                <span class="text-[10px] font-bold text-cyan-700 dark:text-cyan-400 uppercase tracking-wider shrink-0 bg-white/80 dark:bg-gray-800 px-2 py-0.5 rounded">
                                    {{ __('3D Odontogram') }}
                                </span>
                            </div>
                        @endif

                        {{-- Inside Clinic Procedures Done on this Tooth --}}
                        <div>
                            <h5 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white mb-2 flex items-center gap-1.5">
                                <x-heroicon-o-check-circle class="w-4 h-4 text-emerald-500" />
                                <span>{{ __('Inside Clinic Procedures on Tooth #') }}{{ $modalData['tooth'] }} ({{ count($modalData['inside_procedures'] ?? []) }})</span>
                            </h5>
                            <div class="space-y-2">
                                @forelse($modalData['inside_procedures'] as $proc)
                                    <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/40 flex items-start justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="font-bold text-xs text-gray-900 dark:text-white">
                                                {{ $proc->procedureCode?->title ?: 'Clinical Procedure' }}
                                            </div>
                                            <div class="text-[11px] text-gray-500">
                                                {{ __('Doctor:') }} {{ $proc->doctor?->name ?: 'Clinic Doctor' }} &bull; {{ $proc->completed_at ? \Illuminate\Support\Carbon::parse($proc->completed_at)->format('M d, Y') : 'In Plan' }}
                                            </div>
                                            @if($proc->anesthetic_agent || $proc->anesthetic_dosage || $proc->anesthetic_technique)
                                                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 font-medium">
                                                    {{ __('💉 Anesthetic:') }} {{ implode(' &bull; ', array_filter([$proc->anesthetic_agent, $proc->anesthetic_dosage, $proc->anesthetic_technique])) }}
                                                </div>
                                            @endif
                                            @if(!empty($proc->materials_used_json))
                                                <div class="text-[11px] text-blue-700 dark:text-blue-400">
                                                    {{ __('🧪 Materials:') }} {{ is_array($proc->materials_used_json) ? implode(', ', $proc->materials_used_json) : $proc->materials_used_json }}
                                                </div>
                                            @endif
                                            @if(!empty($proc->tools_used_json))
                                                <div class="text-[11px] text-amber-700 dark:text-amber-400">
                                                    {{ __('🔧 Tools:') }} {{ is_array($proc->tools_used_json) ? implode(', ', $proc->tools_used_json) : $proc->tools_used_json }}
                                                </div>
                                            @endif
                                            @if($proc->hemostasis_achieved)
                                                <div class="text-[10px] text-teal-600 dark:text-teal-400 font-semibold">
                                                    {{ __('✨ Hemostasis Achieved') }}
                                                </div>
                                            @endif
                                            @if($proc->chairside_notes)
                                                <p class="text-[11px] text-gray-600 dark:text-gray-300 italic">&ldquo;{{ $proc->chairside_notes }}&rdquo;</p>
                                            @endif
                                        </div>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 shrink-0">
                                            {{ $proc->status }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic">{{ __('No procedures completed in our clinic for this tooth yet.') }}</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Outside Clinic Treatments on this Tooth --}}
                        <div>
                            <h5 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white mb-2 flex items-center gap-1.5">
                                <x-heroicon-o-building-office-2 class="w-4 h-4 text-indigo-500" />
                                <span>{{ __('Outside / Prior Treatments on Tooth #') }}{{ $modalData['tooth'] }} ({{ count($modalData['outside_treatments'] ?? []) }})</span>
                            </h5>
                            <div class="space-y-2">
                                @forelse($modalData['outside_treatments'] as $ext)
                                    <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-800 bg-indigo-50/30 dark:bg-indigo-950/20 flex items-start justify-between">
                                        <div>
                                            <div class="font-bold text-xs text-gray-900 dark:text-white">
                                                {{ $ext->procedure_title }}
                                            </div>
                                            <div class="text-[11px] text-gray-500 mt-0.5">
                                                {{ $ext->clinic_or_doctor_name ?: 'Outside Clinic' }} {{ __('• Year:') }} {{ $ext->performed_year ?: 'Unspecified' }}
                                            </div>
                                            @if($ext->notes)
                                                <p class="text-[11px] text-gray-600 dark:text-gray-300 italic mt-1">&ldquo;{{ $ext->notes }}&rdquo;</p>
                                            @endif
                                        </div>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200">
                                            {{ __('External') }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic">{{ __('No outside treatments recorded for this tooth.') }}</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Post-Op WhatsApp Voice Notes for this Tooth --}}
                        @if(!empty($modalData['voice_notes']) && count($modalData['voice_notes']) > 0)
                            <div>
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white mb-2 flex items-center gap-1.5">
                                    <x-heroicon-o-speaker-wave class="w-4 h-4 text-purple-500" />
                                    <span>{{ __('Post-Op Voice Instructions for Tooth #') }}{{ $modalData['tooth'] }} ({{ count($modalData['voice_notes']) }})</span>
                                </h5>
                                <div class="space-y-2">
                                    @foreach($modalData['voice_notes'] as $vn)
                                        <div class="p-3 rounded-lg border border-purple-100 dark:border-purple-900/50 bg-purple-50/30 dark:bg-purple-950/20 flex items-center justify-between">
                                            <div>
                                                <strong class="text-xs font-bold text-gray-900 dark:text-white block">{{ $vn->title }}</strong>
                                                <span class="text-[11px] text-gray-500">{{ __('Sent via WhatsApp •') }} {{ $vn->created_at->format('M d, Y') }}</span>
                                            </div>
                                            <a href="{{ url('/voice-notes/stream/' . $vn->share_token) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-lg bg-purple-600 text-white hover:bg-purple-500">
                                                <x-heroicon-m-speaker-wave class="w-3.5 h-3.5" />
                                                <span>{{ __('Listen') }}</span>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-800/40">
                        <button 
                            type="button" 
                            wire:click="openAddExternalModal"
                            class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                            {{ __('+ Log Outside Work for Tooth #') }}{{ $modalData['tooth'] }}
                        </button>
                        <button type="button" wire:click="closeModal" class="px-4 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 rounded-xl transition-colors">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- G. QUICK-ADD EXTERNAL TREATMENT MODAL --}}
        @if($activeModal === 'external_add')
            <div class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4" wire:click.self="closeAddExternalModal">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-150">
                    <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-800/40">
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <x-heroicon-m-plus-circle class="w-5 h-5 text-indigo-500" />
                            <span>{{ __('Log External Dental Treatment') }}</span>
                        </h4>
                        <button 
                            type="button"
                            wire:click="closeAddExternalModal"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-heroicon-m-x-mark class="w-5 h-5" />
                        </button>
                    </div>

                    <form wire:submit.prevent="saveExternalTreatment" class="p-4 space-y-3.5">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('Procedure Title') }} <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                wire:model="extProcedureTitle"
                                placeholder="{{ __('e.g. Porcelain Crown, Titanium Implant, Root Canal, Composite Filling') }}"
                                class="w-full text-xs rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-primary-500 focus:border-primary-500 p-2.5"
                                required />
                            @error('extProcedureTitle') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    {{ __('Tooth # (FDI: 11-85)') }}
                                </label>
                                <input 
                                    type="number" 
                                    wire:model="extToothNumber"
                                    placeholder="e.g. 16, 21, 36"
                                    min="11" max="85"
                                    class="w-full text-xs rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-primary-500 focus:border-primary-500 p-2.5" />
                                @error('extToothNumber') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    {{ __('Performed Year') }}
                                </label>
                                <input 
                                    type="text" 
                                    wire:model="extPerformedYear"
                                    placeholder="e.g. 2022"
                                    class="w-full text-xs rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-primary-500 focus:border-primary-500 p-2.5" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('Outside Clinic / Doctor Name') }}
                            </label>
                            <input 
                                type="text" 
                                wire:model="extClinicOrDoctor"
                                placeholder="{{ __('e.g. Dr. Ahmed Clinic, Cairo Center') }}"
                                class="w-full text-xs rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-primary-500 focus:border-primary-500 p-2.5" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                {{ __('Clinical Notes / Observations') }}
                            </label>
                            <textarea 
                                wire:model="extNotes"
                                rows="3"
                                placeholder="{{ __('Add observations on crown margin, existing peri-implant bone, previous endodontic obturation, etc.') }}"
                                class="w-full text-xs rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-primary-500 focus:border-primary-500 p-2.5"></textarea>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2 border-t border-gray-100 dark:border-gray-800">
                            <button 
                                type="button"
                                wire:click="closeAddExternalModal"
                                class="px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 rounded-xl transition-colors">
                                {{ __('Cancel') }}
                            </button>
                            <button 
                                type="submit"
                                class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-md transition-colors">
                                {{ __('Save External Record') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
