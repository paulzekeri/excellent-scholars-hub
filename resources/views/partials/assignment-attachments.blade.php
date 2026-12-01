{{--
    Attachments a tutor added to an assignment: pictures as thumbnails and a PDF
    as a chip, because a PDF has no thumbnail to show. Shared by the learner
    cards, the tutor list and the admin oversight page.

    $size is the Tailwind square used for a picture (e.g. "h-8 w-8").
--}}
@php
    $size = $size ?? 'h-10 w-10';
@endphp
@if($assignment->hasImages())
    <div class="flex flex-wrap items-center gap-2">
        @foreach($assignment->imagePaths() as $attachment)
            @if(\App\Models\Assignment::isPdf($attachment))
                <a href="{{ Storage::url($attachment) }}" target="_blank" rel="noopener" title="Open the PDF"
                   class="inline-flex items-center gap-1 rounded-lg border border-orange-200 bg-orange-50 px-2 py-1 text-[10px] font-bold uppercase text-orange-800 hover:bg-orange-100">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
            @else
                <a href="{{ Storage::url($attachment) }}" target="_blank" rel="noopener" title="Open picture">
                    <img src="{{ Storage::url($attachment) }}" alt="{{ $assignment->title }} attachment" class="{{ $size }} object-cover rounded-lg border border-gray-200 hover:ring-2 hover:ring-blue-400">
                </a>
            @endif
        @endforeach
    </div>
@endif
