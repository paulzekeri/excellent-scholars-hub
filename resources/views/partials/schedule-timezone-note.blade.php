{{--
    Class times are stored on the school clock and converted for whoever is
    reading them (a Toronto learner sees a 1:00 pm Lagos lesson at 7:00 am).
    Print the clock in use so nobody has to guess which timezone a time is in.
--}}
<p class="text-xs text-gray-500">
    <i class="fas fa-globe mr-1"></i>Times are shown in your timezone:
    <strong class="font-semibold text-gray-600">{{ \App\Services\ViewerTimeZone::label() }}</strong>.
</p>
