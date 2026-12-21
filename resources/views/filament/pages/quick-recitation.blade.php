<x-filament-panels::page>
    <style>
        .qr-root {
            direction: rtl;
            --qr-accent: #32CD32;
            --qr-accent-dark: #22a822;
            --qr-bg: #ffffff;
            --qr-bg-soft: #f8fafc;
            --qr-border: #e5e7eb;
            --qr-text: #111827;
            --qr-muted: #6b7280;
            padding-bottom: 48px;
        }

        .dark .qr-root {
            --qr-bg: #111827;
            --qr-bg-soft: #1f2937;
            --qr-border: rgba(255, 255, 255, 0.08);
            --qr-text: #f3f4f6;
            --qr-muted: #9ca3af;
        }

        [x-cloak] { display: none !important; }

        /* Sticky toolbar */
        .qr-toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--qr-bg);
            border: 1px solid var(--qr-border);
            border-radius: 16px;
            padding: 12px;
            margin-bottom: 16px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .qr-search {
            width: 100%;
            background: var(--qr-bg-soft);
            border: 1px solid var(--qr-border);
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 15px;
            color: var(--qr-text);
            outline: none;
        }

        .qr-search:focus {
            border-color: var(--qr-accent);
        }

        .qr-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
        }

        .qr-tab {
            border: 1px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-muted);
            font-size: 13px;
            font-weight: 700;
            padding: 8px 6px;
            border-radius: 10px;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }

        .qr-tab.active {
            background: var(--qr-accent);
            border-color: var(--qr-accent);
            color: #ffffff;
        }

        /* Student cards grid */
        .qr-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        @media (min-width: 768px) {
            .qr-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1280px) {
            .qr-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .qr-card {
            background: var(--qr-bg);
            border: 1px solid var(--qr-border);
            border-radius: 16px;
            padding: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            cursor: pointer;
            transition: border-color 0.15s ease, transform 0.12s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .qr-card:active {
            transform: scale(0.985);
        }

        .qr-card.done-today {
            border-right: 4px solid var(--qr-accent);
        }

        .qr-card-info {
            min-width: 0;
            flex: 1;
        }

        .qr-card-name {
            font-size: 16px;
            font-weight: 800;
            color: var(--qr-text);
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .qr-card-meta {
            margin-top: 4px;
            font-size: 12px;
            color: var(--qr-muted);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        .qr-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .qr-badge-done {
            background: rgba(50, 205, 50, 0.14);
            color: #15803d;
        }

        .dark .qr-badge-done {
            color: #86efac;
        }

        .qr-badge-juz {
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            border: 1px solid var(--qr-border);
        }

        .qr-card-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .qr-att-btn {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 10px;
            border-radius: 10px;
            border: 1px solid transparent;
            cursor: pointer;
        }

        .qr-att-btn.present {
            background: rgba(34, 197, 94, 0.14);
            color: #15803d;
            border-color: rgba(34, 197, 94, 0.35);
        }

        .dark .qr-att-btn.present {
            color: #86efac;
        }

        .qr-att-btn.absent {
            background: rgba(239, 68, 68, 0.10);
            color: #dc2626;
            border-color: rgba(239, 68, 68, 0.25);
        }

        .dark .qr-att-btn.absent {
            color: #fca5a5;
        }

        .qr-plus-btn {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--qr-accent);
            color: #ffffff;
            border: none;
            font-size: 22px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(50, 205, 50, 0.25);
        }

        /* Bottom Sheet Modal */
        .qr-overlay {
            position: fixed;
            inset: 0;
            z-index: 60;
            background: rgba(0, 0, 0, 0.55);
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        @media (min-width: 768px) {
            .qr-overlay {
                align-items: center;
                padding: 16px;
            }
        }

        .qr-sheet {
            width: 100%;
            max-width: 560px;
            max-height: 92vh;
            background: var(--qr-bg);
            border-radius: 22px 22px 0 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.25);
        }

        @media (min-width: 768px) {
            .qr-sheet {
                border-radius: 22px;
                max-height: 88vh;
            }
        }

        .qr-sheet-header {
            padding: 14px 16px 10px;
            border-bottom: 1px solid var(--qr-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .qr-sheet-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--qr-text);
        }

        .qr-sheet-close {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 1px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            font-size: 18px;
            cursor: pointer;
        }

        .qr-sheet-body {
            padding: 14px 16px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        /* Juz switcher */
        .qr-juz-bar {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qr-juz-nav {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            flex-shrink: 0;
        }

        .qr-juz-select {
            flex: 1;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            padding: 0 12px;
            font-size: 14px;
            font-weight: 700;
        }

        /* Segmented pill rows */
        .qr-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 700;
            color: var(--qr-muted);
            margin-bottom: 6px;
        }

        .qr-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .qr-pill {
            flex: 1 1 auto;
            min-width: 64px;
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            cursor: pointer;
            transition: all 0.12s ease;
        }

        .qr-pill.active {
            background: var(--qr-accent);
            border-color: var(--qr-accent);
            color: #ffffff;
        }

        /* Pages / Suras Touch Grid */
        .qr-pages-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        @media (max-width: 380px) {
            .qr-pages-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .qr-page-btn {
            position: relative;
            min-height: 48px;
            padding: 6px 4px;
            border-radius: 12px;
            border: 1.5px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            font-size: 13px;
            font-weight: 700;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            cursor: pointer;
            text-align: center;
            line-height: 1.2;
            transition: all 0.12s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .qr-page-btn.is-next {
            border-style: dashed;
            border-color: var(--qr-accent);
        }

        .qr-page-btn.selected {
            background: var(--qr-accent);
            border-color: var(--qr-accent);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(50, 205, 50, 0.30);
        }

        .qr-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            position: absolute;
            top: 5px;
            left: 5px;
        }

        .qr-flag-dot {
            position: absolute;
            top: 4px;
            right: 5px;
            font-size: 9px;
            font-weight: 800;
            padding: 0 4px;
            border-radius: 4px;
            color: #ffffff;
        }

        .qr-next-tag {
            font-size: 9px;
            font-weight: 800;
            color: var(--qr-accent);
        }

        .qr-page-btn.selected .qr-next-tag {
            color: #ffffff;
        }

        .qr-mini-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qr-link-btn {
            background: none;
            border: none;
            color: var(--qr-accent-dark);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            padding: 2px 4px;
        }

        .dark .qr-link-btn {
            color: #86efac;
        }

        /* Collapsible extras */
        .qr-extras-box {
            border: 1px solid var(--qr-border);
            border-radius: 12px;
            padding: 10px 12px;
            background: var(--qr-bg-soft);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .qr-check-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--qr-text);
            cursor: pointer;
        }

        .qr-check-row input {
            width: 17px;
            height: 17px;
            accent-color: var(--qr-accent);
        }

        /* Sticky footer inside bottom sheet */
        .qr-sheet-footer {
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            border-top: 1px solid var(--qr-border);
            background: var(--qr-bg);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qr-save-btn {
            flex: 1;
            height: 48px;
            border-radius: 14px;
            border: none;
            background: var(--qr-accent);
            color: #ffffff;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            transition: opacity 0.15s ease;
        }

        .qr-save-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .qr-tracker-link {
            height: 48px;
            padding: 0 12px;
            border-radius: 14px;
            border: 1px solid var(--qr-border);
            background: var(--qr-bg-soft);
            color: var(--qr-text);
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            white-space: nowrap;
        }

        .qr-empty {
            text-align: center;
            padding: 36px 16px;
            color: var(--qr-muted);
            font-size: 14px;
            background: var(--qr-bg);
            border: 1px dashed var(--qr-border);
            border-radius: 16px;
        }
    </style>

    @php
        $cards = $this->studentCards;
        $totalCount = $cards->count();
        $doneCount = $cards->where('done_today', true)->count();
        $pendingCount = $totalCount - $doneCount;
    @endphp

    <div
        class="qr-root"
        x-data="quickRecitationSheet({
            juzList: @js($this->juzList),
        })"
        @keydown.escape.window="closeSheet()"
    >
        {{-- Sticky Search & Status Filter --}}
        <div class="qr-toolbar">
            <input
                type="search"
                class="qr-search"
                placeholder="ابحث باسم التلميذ..."
                x-model.trim="search"
            />

            <div class="qr-tabs">
                <button type="button" class="qr-tab" :class="{ active: filter === 'pending' }" @click="filter = 'pending'">
                    لم يسمّع ({{ $pendingCount }})
                </button>
                <button type="button" class="qr-tab" :class="{ active: filter === 'done' }" @click="filter = 'done'">
                    سمّع اليوم ({{ $doneCount }})
                </button>
                <button type="button" class="qr-tab" :class="{ active: filter === 'all' }" @click="filter = 'all'">
                    الكل ({{ $totalCount }})
                </button>
            </div>
        </div>

        {{-- Student Cards --}}
        @if($cards->isEmpty())
            <div class="qr-empty">
                لا يوجد تلاميذ في الحلقة المحددة حالياً.
            </div>
        @else
            <div class="qr-grid">
                @foreach($cards as $card)
                    <div
                        wire:key="qr-student-{{ $card['id'] }}"
                        class="qr-card {{ $card['done_today'] ? 'done-today' : '' }}"
                        x-show="matchesCard(@js($card['name']), @js($card['done_today']))"
                        @click="openStudent({{ $card['id'] }}, {{ $card['active_juz_id'] ?? 'null' }})"
                    >
                        <div class="qr-card-info">
                            <div class="qr-card-name">
                                <span>{{ $card['name'] }}</span>
                                @if($card['done_today'])
                                    <span class="qr-badge qr-badge-done">
                                        ✓ اليوم ({{ $card['today_count'] }})
                                    </span>
                                @endif
                            </div>

                            <div class="qr-card-meta">
                                <span class="qr-badge qr-badge-juz">{{ $card['active_juz_name'] }}</span>
                                @if($card['last_summary'])
                                    <span>آخر تسميع: {{ $card['last_summary'] }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="qr-card-actions">
                            <button
                                type="button"
                                class="qr-att-btn {{ $card['is_present'] ? 'present' : 'absent' }}"
                                wire:click.stop="toggleAttendance({{ $card['id'] }})"
                                title="تبديل الحضور"
                            >
                                {{ $card['is_present'] ? 'حاضر' : 'غائب' }}
                            </button>

                            <button
                                type="button"
                                class="qr-plus-btn"
                                @click.stop="openStudent({{ $card['id'] }}, {{ $card['active_juz_id'] ?? 'null' }})"
                                aria-label="تسجيل تسميع"
                            >
                                +
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Zero-Lag Alpine.js Bottom Sheet --}}
        <div
            x-cloak
            x-show="sheetOpen"
            x-transition.opacity.duration.150ms
            class="qr-overlay"
            @click.self="closeSheet()"
        >
            <div class="qr-sheet" @click.stop>
                {{-- Header --}}
                <div class="qr-sheet-header">
                    <div>
                        <div class="qr-sheet-title" x-text="studentName"></div>
                        <div style="font-size: 12px; color: var(--qr-muted);" x-show="!loading">
                            <span x-text="juzName"></span>
                            —
                            <span x-text="memorizedCount + ' / ' + totalCount + ' ' + unit"></span>
                        </div>
                    </div>
                    <button type="button" class="qr-sheet-close" @click="closeSheet()">✕</button>
                </div>

                {{-- Body --}}
                <div class="qr-sheet-body">
                    {{-- Juz Switcher --}}
                    <div class="qr-juz-bar">
                        <button type="button" class="qr-juz-nav" @click="stepJuz(-1)" :disabled="loading" title="الجزء السابق">›</button>

                        <select
                            class="qr-juz-select"
                            x-model.number="currentJuzId"
                            @change="switchJuz(currentJuzId)"
                            :disabled="loading"
                        >
                            <template x-for="j in juzList" :key="j.id">
                                <option :value="j.id" x-text="j.number + ' - ' + j.name"></option>
                            </template>
                        </select>

                        <button type="button" class="qr-juz-nav" @click="stepJuz(1)" :disabled="loading" title="الجزء التالي">‹</button>
                    </div>

                    {{-- Loading state --}}
                    <div x-show="loading" style="text-align: center; padding: 32px 0; color: var(--qr-muted); font-weight: 700;">
                        جاري تحميل الصفحات...
                    </div>

                    <template x-if="!loading">
                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            {{-- Recitation Type --}}
                            <div x-show="!isFlagOnly()">
                                <div class="qr-label-row">
                                    <span>النوع</span>
                                </div>
                                <div class="qr-pills">
                                    <template x-for="t in types" :key="t.value">
                                        <button
                                            type="button"
                                            class="qr-pill"
                                            :class="{ active: type === t.value }"
                                            @click="type = t.value"
                                            x-text="t.label"
                                        ></button>
                                    </template>
                                </div>
                            </div>

                            {{-- Pages / Suras Grid --}}
                            <div>
                                <div class="qr-label-row">
                                    <span>اختر <span x-text="unit === 'سورة' ? 'السور' : 'الصفحات'"></span> (<span x-text="selectedChildren.length"></span>)</span>
                                    <div class="qr-mini-actions">
                                        <button
                                            type="button"
                                            class="qr-link-btn"
                                            x-show="nextLabel && !isSelected(nextLabel)"
                                            @click="toggleChild(nextLabel)"
                                        >
                                            + التالي (<span x-text="nextLabel"></span>)
                                        </button>
                                        <button type="button" class="qr-link-btn" @click="toggleAll()">
                                            <span x-text="selectedChildren.length === children.length ? 'إلغاء الكل' : 'تحديد الكل'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div class="qr-pages-grid">
                                    <template x-for="child in children" :key="child.label">
                                        <button
                                            type="button"
                                            class="qr-page-btn"
                                            :class="{
                                                selected: isSelected(child.label),
                                                'is-next': child.label === nextLabel && !isSelected(child.label),
                                            }"
                                            @click="toggleChild(child.label)"
                                        >
                                            <span
                                                class="qr-dot"
                                                x-show="child.dot && !isSelected(child.label)"
                                                :style="'background-color:' + child.dot"
                                            ></span>

                                            <span
                                                class="qr-flag-dot"
                                                x-show="child.needs_rememorisation && !isSelected(child.label)"
                                                style="background: #f97316;"
                                            >إعادة</span>

                                            <span
                                                class="qr-flag-dot"
                                                x-show="!child.needs_rememorisation && child.needs_revision && !isSelected(child.label)"
                                                style="background: #8b5cf6;"
                                            >مراجعة</span>

                                            <span x-text="child.label"></span>

                                            <span
                                                class="qr-next-tag"
                                                x-show="child.label === nextLabel && !isSelected(child.label)"
                                            >التالي</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- Grade Pills (Default: ممتاز) --}}
                            <div x-show="!isFlagOnly()">
                                <div class="qr-label-row">
                                    <span>التقييم</span>
                                </div>
                                <div class="qr-pills">
                                    <template x-for="g in grades" :key="g">
                                        <button
                                            type="button"
                                            class="qr-pill"
                                            :class="{ active: grade === g }"
                                            @click="grade = g"
                                            x-text="g"
                                        ></button>
                                    </template>
                                </div>
                            </div>

                            {{-- Test Name (only when type === test) --}}
                            <div x-show="!isFlagOnly() && type === 'test'">
                                <div class="qr-label-row"><span>اسم الاختبار (اختياري)</span></div>
                                <input
                                    type="text"
                                    class="qr-search"
                                    placeholder="مثال: اختبار سبر جزء عم"
                                    x-model="lastTestName"
                                />
                            </div>

                            {{-- Collapsible Extra Options --}}
                            <div>
                                <button
                                    type="button"
                                    class="qr-link-btn"
                                    @click="showExtras = !showExtras"
                                    x-text="showExtras ? 'إخفاء الخيارات الإضافية ▴' : 'خيارات إضافية (بدون نقاط / إعادة / مراجعة) ▾'"
                                ></button>

                                <div x-show="showExtras" class="qr-extras-box" style="margin-top: 6px;">
                                    <label class="qr-check-row" x-show="!isFlagOnly()">
                                        <input type="checkbox" x-model="isNoPoints" />
                                        <span>بدون نقاط</span>
                                    </label>
                                    <label class="qr-check-row">
                                        <input type="checkbox" x-model="isNeedRememorisation" />
                                        <span>تحديد الصفحات لإعادة الحفظ</span>
                                    </label>
                                    <label class="qr-check-row">
                                        <input type="checkbox" x-model="isNeedRevision" />
                                        <span>تحديد الصفحات للمراجعة</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Footer --}}
                <div class="qr-sheet-footer">
                    <button
                        type="button"
                        class="qr-save-btn"
                        :disabled="saving || loading || selectedChildren.length === 0"
                        @click="submit()"
                    >
                        <span x-show="!saving">
                            <span x-text="isFlagOnly() ? 'حفظ التنبيه' : 'حفظ التسميع'"></span>
                            <span x-show="selectedChildren.length > 0" x-text="' (' + selectedChildren.length + ')'"></span>
                        </span>
                        <span x-show="saving">جاري الحفظ...</span>
                    </button>

                    <a
                        class="qr-tracker-link"
                        :href="trackerUrl"
                        x-show="trackerUrl"
                        title="صفحة الأجزاء الكاملة"
                    >
                        كل الأجزاء
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function quickRecitationSheet({ juzList }) {
            return {
                juzList,
                search: '',
                filter: 'pending',

                sheetOpen: false,
                loading: false,
                saving: false,
                showExtras: false,

                studentId: null,
                studentName: '',
                trackerUrl: '',

                currentJuzId: null,
                juzName: '',
                unit: 'صفحة',
                nextLabel: null,
                memorizedCount: 0,
                totalCount: 0,
                children: [],

                type: 'memorization',
                grade: 'ممتاز',
                selectedChildren: [],
                isNoPoints: false,
                isNeedRememorisation: false,
                isNeedRevision: false,
                lastTestName: '',

                types: [
                    { value: 'memorization', label: 'حفظ' },
                    { value: 'serd', label: 'سرد' },
                    { value: 'revision', label: 'مراجعة' },
                    { value: 'test', label: 'اختبار' },
                ],
                grades: ['ممتاز', 'جيد جدا', 'جيد', 'مقبول', 'ضعيف'],

                matchesCard(name, doneToday) {
                    if (this.filter === 'pending' && doneToday) return false;
                    if (this.filter === 'done' && !doneToday) return false;
                    if (!this.search) return true;
                    return name.toLowerCase().includes(this.search.toLowerCase());
                },

                isFlagOnly() {
                    return this.isNeedRememorisation || this.isNeedRevision;
                },

                isSelected(label) {
                    return this.selectedChildren.includes(label);
                },

                toggleChild(label) {
                    const idx = this.selectedChildren.indexOf(label);
                    if (idx === -1) {
                        this.selectedChildren.push(label);
                    } else {
                        this.selectedChildren.splice(idx, 1);
                    }
                },

                toggleAll() {
                    if (this.selectedChildren.length === this.children.length) {
                        this.selectedChildren = [];
                    } else {
                        this.selectedChildren = this.children.map((c) => c.label);
                    }
                },

                async openStudent(studentId, activeJuzId) {
                    this.studentId = studentId;
                    this.sheetOpen = true;
                    this.loading = true;
                    this.showExtras = false;
                    this.resetForm();

                    try {
                        const data = await this.$wire.loadStudentJuz(studentId, activeJuzId);
                        this.applyJuzData(data);
                    } finally {
                        this.loading = false;
                    }
                },

                async switchJuz(curriculumId) {
                    if (!this.studentId || !curriculumId) return;
                    this.loading = true;
                    this.selectedChildren = [];

                    try {
                        const data = await this.$wire.loadStudentJuz(this.studentId, curriculumId);
                        this.applyJuzData(data);
                    } finally {
                        this.loading = false;
                    }
                },

                stepJuz(delta) {
                    const idx = this.juzList.findIndex((j) => j.id === this.currentJuzId);
                    if (idx === -1) return;
                    const next = this.juzList[idx + delta];
                    if (next) {
                        this.currentJuzId = next.id;
                        this.switchJuz(next.id);
                    }
                },

                applyJuzData(data) {
                    this.studentName = data.student_name;
                    this.trackerUrl = data.tracker_url;
                    this.currentJuzId = data.juz_id;
                    this.juzName = data.juz_name;
                    this.unit = data.unit;
                    this.nextLabel = data.next_label;
                    this.memorizedCount = data.memorized_count;
                    this.totalCount = data.total_count;
                    this.children = data.children || [];
                },

                resetForm() {
                    this.type = 'memorization';
                    this.grade = 'ممتاز';
                    this.selectedChildren = [];
                    this.isNoPoints = false;
                    this.isNeedRememorisation = false;
                    this.isNeedRevision = false;
                    this.lastTestName = '';
                },

                closeSheet() {
                    if (this.saving) return;
                    this.sheetOpen = false;
                },

                async submit() {
                    if (this.saving || this.selectedChildren.length === 0) return;
                    this.saving = true;

                    try {
                        const res = await this.$wire.saveRecitation({
                            student_id: this.studentId,
                            curriculum_id: this.currentJuzId,
                            type: this.type,
                            grade: this.grade,
                            selected_children: this.selectedChildren,
                            is_no_points: this.isNoPoints,
                            is_need_rememorisation: this.isNeedRememorisation,
                            is_need_revision: this.isNeedRevision,
                            last_test_name: this.lastTestName || null,
                        });

                        if (res && res.ok) {
                            this.sheetOpen = false;
                        }
                    } finally {
                        this.saving = false;
                    }
                },
            };
        }
    </script>
</x-filament-panels::page>