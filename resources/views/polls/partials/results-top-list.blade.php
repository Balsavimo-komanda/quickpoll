<div id="results-top-list" data-display="top_list">
    @foreach ($resultRows as $row)
        <div
            class="mb-4"
            data-option-id="{{ $row['id'] }}"
            data-votes="{{ $row['votes_count'] }}"
            data-percent="{{ $row['percent'] }}"
        >
            <div class="d-flex justify-content-between mb-1">
                <strong>{{ $row['text'] }}</strong>

                <span class="text-muted">
                    {{ $row['percent'] }}%
                </span>
            </div>

            @if (isset($selectedOptionId) && $row['id'] == $selectedOptionId)
                <small class="text-primary">Tavo balsas</small>
            @endif

            <div class="progress mt-2" style="height: 12px;">
                <div
                    class="progress-bar"
                    role="progressbar"
                    style="width: {{ $row['percent'] }}%"
                    aria-label="{{ $row['text'] }}"
                    aria-valuenow="{{ $row['percent'] }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                ></div>
            </div>

            <small class="text-muted">
                {{ $row['votes_count'] }} balsai
            </small>
        </div>
    @endforeach
</div>
