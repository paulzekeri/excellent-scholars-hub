@extends('layouts.app')
@section('title', 'Sessions Without a Link')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.schedules.index') }}" class="text-blue-600 hover:text-blue-800 mb-4 inline-block"><i class="fas fa-arrow-left mr-1"></i> Back to Schedules</a>

    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Sessions Without a Meeting Link</h1>
        <p class="text-gray-600 mt-1">
            These are the class sessions created before a meeting link became compulsory.
            Learners cannot join them &mdash; no <strong>Join</strong> button appears on their timetable &mdash; so pick a
            class and a date range, check the list, then delete the set in one step.
        </p>
    </div>

    <div class="bg-white rounded-xl shadow-md p-4 mb-6">
        <form method="GET" action="{{ route('admin.schedules.without-links') }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label for="cleanup-class" class="block text-xs font-medium text-gray-600 mb-1">Class</label>
                    <select id="cleanup-class" name="class_id" class="block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All classes</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ (string) $filters['class_id'] === (string) $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cleanup-from" class="block text-xs font-medium text-gray-600 mb-1">From (date)</label>
                    <input id="cleanup-from" type="date" name="from" value="{{ $filters['from'] }}" class="block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    @error('from')<p class="mt-1 text-xs text-orange-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cleanup-to" class="block text-xs font-medium text-gray-600 mb-1">To (date)</label>
                    <input id="cleanup-to" type="date" name="to" value="{{ $filters['to'] }}" class="block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    @error('to')<p class="mt-1 text-xs text-orange-700">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800 transition"><i class="fas fa-filter mr-1"></i> Preview</button>
                    <a href="{{ route('admin.schedules.without-links', ['from' => '', 'to' => '', 'class_id' => '']) }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-200 transition">Clear</a>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-2">
                <i class="fas fa-info-circle mr-1"></i>Only sessions <strong>without</strong> a meeting link are ever listed here, and
                <strong>completed sessions are skipped</strong> because they already count on the monthly tutor report.
                The dates are on your clock ({{ \App\Services\ViewerTimeZone::label() }}).
            </p>
        </form>
    </div>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
        <span>
            <strong class="text-gray-700">{{ $matchedSessions }}</strong> session{{ $matchedSessions === 1 ? '' : 's' }} match
            @if($matchedSessions > $sessions->count())
                &middot; showing the first {{ $sessions->count() }}
            @endif
        </span>
        <span>
            <strong class="text-gray-700">{{ $totalLinkless }}</strong> session{{ $totalLinkless === 1 ? '' : 's' }} without a meeting link in total
        </span>
    </div>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-[#EAF2FB]">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Title</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Class</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Tutor</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Start</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($sessions as $session)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm font-medium text-gray-800">
                                {{ $session->title }}
                                @if($session->isRecurring())
                                    <span class="ml-2 px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-blue-100 text-blue-800" title="{{ $session->seriesLabel() }}">Weekly</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                {{ $session->class->name ?? 'Class' }}
                                <div class="text-xs text-gray-500">{{ $session->subjectName() }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm">{{ optional(optional($session->tutor)->user)->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">{{ $session->startInViewerTimeZone()->format('M d, Y h:i A') }}</td>
                            <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full @if($session->status == 'scheduled') bg-blue-100 text-blue-800 @else bg-sun-light text-sun-ink @endif">{{ ucfirst($session->status) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
                                <i class="fas fa-check-circle mr-2 text-green-600"></i>
                                No session matches these filters &mdash; there is nothing to clean up here.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($matchedSessions > 0)
            <div class="border-t p-4 bg-gray-50">
                <form action="{{ route('admin.schedules.without-links.destroy') }}" method="POST" onsubmit="return confirm('Delete {{ $matchedSessions }} session(s) without a meeting link? Their attendance records are deleted with them. This cannot be undone.');">
                    @csrf @method('DELETE')
                    <input type="hidden" name="class_id" value="{{ $filters['class_id'] }}">
                    <input type="hidden" name="from" value="{{ $filters['from'] }}">
                    <input type="hidden" name="to" value="{{ $filters['to'] }}">
                    <label class="flex items-start gap-2 text-sm text-gray-700 mb-3">
                        <input type="checkbox" name="confirm" value="1" required class="mt-1">
                        <span>
                            I understand that all <strong>{{ $matchedSessions }}</strong> session{{ $matchedSessions === 1 ? '' : 's' }} listed above
                            (and any attendance recorded on them) will be <strong>permanently deleted</strong>. Tutors can recreate
                            their classes with a meeting link, and learners keep the rest of their timetable.
                        </span>
                    </label>
                    @error('confirm')<p class="mb-3 text-xs text-orange-700">{{ $message }}</p>@enderror
                    <button type="submit" class="bg-orange-700 text-white px-6 py-2 rounded-lg hover:bg-orange-800 transition">
                        <i class="fas fa-trash mr-1"></i> Delete {{ $matchedSessions }} session{{ $matchedSessions === 1 ? '' : 's' }}
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
