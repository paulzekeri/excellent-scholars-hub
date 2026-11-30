@extends('layouts.app')
@section('title', 'Manage Classes')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Manage Classes</h1>
            <p class="text-gray-600 mt-1">All classes on the platform. Every class starts switched <strong>off</strong> for the website — use the switches in the <strong>Landing Page</strong> column to choose which ones appear.</p>
        </div>
        <a href="{{ route('admin.classes.create') }}" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-plus mr-1"></i> New Class</a>
    </div>
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-orange-100 border border-orange-400 text-orange-800 px-4 py-3 rounded-lg mb-4">{{ session('error') }}</div>
    @endif

    <form id="class-filters" method="GET" action="{{ route('admin.classes.index') }}" class="bg-white rounded-xl shadow-md p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label for="class-name-filter" class="block text-xs font-medium text-gray-600 mb-1">Class name</label>
                <input id="class-name-filter" type="search" name="name" value="{{ $nameFilter }}" placeholder="Search class name" autocomplete="off"
                    class="block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label for="class-subject-filter" class="block text-xs font-medium text-gray-600 mb-1">Subject</label>
                <select id="class-subject-filter" name="subject_id"
                    class="block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All subjects</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ (string) $subjectFilter === (string) $subject->id ? 'selected' : '' }}>{{ $subject->name }}{{ $subject->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="class-tutor-filter" class="block text-xs font-medium text-gray-600 mb-1">Tutor</label>
                <select id="class-tutor-filter" name="tutor_id"
                    class="block w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All tutors</option>
                    @foreach($tutors as $tutor)
                        <option value="{{ $tutor->id }}" {{ (string) $tutorFilter === (string) $tutor->id ? 'selected' : '' }}>{{ $tutor->user->name ?? 'Tutor' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800 transition"><i class="fas fa-filter mr-1"></i> Filter</button>
                @if($isFiltered)
                    <a href="{{ route('admin.classes.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-200 transition">Reset</a>
                @endif
            </div>
        </div>
        <p class="mt-3 text-xs text-gray-500">
            <i class="fas fa-list mr-1"></i>
            Showing <strong class="text-gray-700">{{ $classes->total() }}</strong> {{ \Illuminate\Support\Str::plural('class', $classes->total()) }}
            @if($isFiltered)
                matching your filters — the filters combine.
            @else
                on the platform.
            @endif
        </p>
    </form>
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-[#EAF2FB]">
                    <tr><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Name</th><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Code</th><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Lead Tutor</th><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Subjects &amp; Teachers</th><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Students</th><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Landing Page</th><th class="px-6 py-3 text-left text-xs font-semibold text-[#0a2550] uppercase">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($classes as $class)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-medium">{{ $class->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $class->code }}</td>
                        <td class="px-6 py-4 text-sm">{{ $class->tutor->user->name ?? 'N/A' }}</td>
                        <td class="px-6 py-4 text-sm">
                            @if($class->subjectAssignments->isNotEmpty())
                                <ul class="space-y-1">
                                    @foreach($class->subjectAssignments as $assignment)
                                        <li>
                                            <span class="font-medium text-gray-800">{{ $assignment->subject->name ?? 'Subject' }}</span>
                                            <span class="text-gray-500">— {{ $assignment->tutor->user->name ?? 'Not assigned yet' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                {{ $class->subjectSummary() }}
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm">{{ $class->learners_count ?? $class->learners->count() }} / {{ $class->max_students ?? 'No limit' }}</td>
                        <td class="px-6 py-4 text-sm">
                            <form action="{{ route('admin.classes.landing.toggle', $class) }}" method="POST" class="inline-flex items-center gap-2">
                                @csrf
                                <button type="submit" role="switch" aria-checked="{{ $class->show_on_landing ? 'true' : 'false' }}"
                                    aria-label="{{ $class->show_on_landing ? 'Switch off ' . $class->name . ' on the landing page' : 'Switch on ' . $class->name . ' on the landing page' }}"
                                    title="{{ $class->show_on_landing ? 'Shown on the landing page — click to switch off' : 'Hidden from the landing page — click to switch on' }}"
                                    class="relative inline-flex h-6 w-11 flex-shrink-0 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 {{ $class->show_on_landing ? 'bg-green-500' : 'bg-gray-300' }}">
                                    <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $class->show_on_landing ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                </button>
                                <span class="text-xs font-medium {{ $class->show_on_landing ? 'text-green-700' : 'text-gray-500' }}">{{ $class->show_on_landing ? 'On' : 'Off' }}</span>
                            </form>
                            @unless($class->is_active)
                                <span class="mt-1 block text-[10px] font-semibold text-orange-700">Class inactive — never shown</span>
                            @endunless
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <a href="{{ route('admin.classes.show', $class) }}" class="text-green-600 hover:text-green-800 mr-3" title="Manage Students"><i class="fas fa-users"></i></a>
                            <a href="{{ route('admin.classes.edit', $class) }}" class="text-blue-600 hover:text-blue-800 mr-3" title="Edit"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.classes.destroy', $class) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">@csrf @method('DELETE')<button type="submit" class="text-orange-700 hover:text-orange-900" title="Delete"><i class="fas fa-trash"></i></button></form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-chalkboard text-3xl text-gray-300 mb-2 block"></i>
                            No classes match this filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t">{{ $classes->links() }}</div>
    </div>
</div>
@endsection
