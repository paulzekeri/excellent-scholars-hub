@extends('layouts.app')
@section('title', 'Edit Session')
@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('tutor.schedules.index', ['week' => $schedule->startInViewerTimeZone()->toDateString()]) }}" class="text-blue-600 hover:text-blue-800 mb-4 inline-block"><i class="fas fa-arrow-left mr-1"></i> Back to schedules</a>
    <div class="bg-white rounded-xl shadow-md p-8">
        <h1 class="text-2xl font-bold text-gray-800 mb-1">Edit Class Session</h1>
        <p class="text-sm text-gray-600 mb-6">
            You can change the <strong>time</strong> (if the lesson moves) and the <strong>meeting link</strong> (if the room changes).
            Everything else on this lesson is set by the school.
        </p>

        {{-- Read-only: the lesson itself. Only the time and the link are editable. --}}
        <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4 mb-6">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-[#0a2550]">Lesson</dt>
                    <dd class="text-gray-800 font-medium">
                        {{ $schedule->title }}
                        @if($schedule->isRecurring())
                            <span class="ml-2 px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-blue-100 text-blue-800" title="{{ $schedule->seriesLabel() }}">Weekly</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-[#0a2550]">Class &amp; subject</dt>
                    <dd class="text-gray-800">{{ $schedule->class->name ?? 'Class' }}<span class="text-gray-500"> &middot; </span>{{ $schedule->subjectName() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-[#0a2550]">Platform</dt>
                    <dd class="text-gray-800">{{ $schedule->platformLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-[#0a2550]">Status</dt>
                    <dd class="text-gray-800">{{ ucfirst($schedule->status) }}</dd>
                </div>
            </dl>
            @if($schedule->isRecurring())
                <p class="text-xs text-gray-600 mt-3">
                    <i class="fas fa-sync-alt mr-1"></i>{{ $schedule->seriesLabel() }} &mdash; changing this row changes this one session only; the other sessions in the series keep their time and link.
                </p>
            @endif
        </div>

        <form action="{{ route('tutor.schedules.update', $schedule) }}" method="POST" class="space-y-6">@csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="start_time" class="block text-sm font-medium text-gray-700">Start Time</label>
                    <input id="start_time" type="datetime-local" name="start_time" value="{{ old('start_time', $schedule->start_time ? $schedule->start_time->format('Y-m-d\TH:i') : '') }}" required class="mt-1 block w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-blue-500 focus:border-blue-500">
                    @error('start_time')<p class="mt-1 text-xs text-orange-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-medium text-gray-700">End Time</label>
                    <input id="end_time" type="datetime-local" name="end_time" value="{{ old('end_time', $schedule->end_time ? $schedule->end_time->format('Y-m-d\TH:i') : '') }}" required class="mt-1 block w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-blue-500 focus:border-blue-500">
                    @error('end_time')<p class="mt-1 text-xs text-orange-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="text-xs text-gray-500 -mt-2">
                <i class="fas fa-globe mr-1"></i>Times are entered on the school clock
                (<strong class="font-semibold text-gray-600">{{ \App\Services\ViewerTimeZone::school() }}</strong>).
                Each person sees them converted to their own timezone.
            </p>

            <div>
                <label for="meeting_link" class="block text-sm font-medium text-gray-700">Meeting Link</label>
                <input id="meeting_link" type="url" name="meeting_link" value="{{ old('meeting_link', $schedule->meeting_link) }}" required class="mt-1 block w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-blue-500 focus:border-blue-500" placeholder="https://meet.google.com/...">
                @error('meeting_link')<p class="mt-1 text-xs text-orange-700">{{ $message }}</p>@enderror
                <p class="text-xs text-gray-500 mt-1">Required &mdash; paste the Google Meet, Zoom or Jitsi link your learners will use to join this lesson.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-save mr-1"></i> Save changes</button>
                <a href="{{ route('tutor.schedules.index', ['week' => $schedule->startInViewerTimeZone()->toDateString()]) }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
