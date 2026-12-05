<ul class="org-staff" role="list">
    @foreach ($staff as [$position, $name, $rank])
        <li>
            <p class="org-staff-position">{{ $position }}</p>
            <p class="org-person">{{ $name }}</p>
            @if ($rank)
                <p class="org-rank">{{ $rank }}</p>
            @endif
        </li>
    @endforeach
</ul>
