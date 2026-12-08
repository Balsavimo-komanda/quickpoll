<figure class="mb-4" id="results-pie-chart" data-display="pie_chart">

    <figcaption class="visually-hidden" id="pie-chart-description">
        Skritulinė diagrama.
        Iš viso balsų: {{ $total }}.
        Tikslūs kiekiai ir procentai pateikti po diagrama.
    </figcaption>

    <svg
        viewBox="0 0 200 200"
        role="img"
        aria-labelledby="pie-chart-title pie-chart-description"
        class="d-block mx-auto mb-4 w-100"
        style="max-width: 320px; height: auto;"
    >
        <title id="pie-chart-title">
            Apklausos „{{ $poll->title }}“ rezultatai
        </title>

        @php
            $startAngle = -M_PI / 2;
        @endphp

        @foreach ($resultRows as $row)
            @if ($row['votes_count'] > 0)
                @if ($row['votes_count'] === $total)
                    <circle
                        cx="100"
                        cy="100"
                        r="90"
                        fill="{{ $row['color'] }}"
                    >
                        <title>
                            {{ $row['text'] }}:
                            {{ $row['votes_count'] }} balsai
                            ({{ $row['percent'] }}%)
                        </title>
                    </circle>
                @else
                    @php
                        $angle = 2 * M_PI * $row['votes_count'] / $total;
                        $endAngle = $startAngle + $angle;

                        $path = sprintf(
                            'M 100 100 L %.6F %.6F A 90 90 0 %d 1 %.6F %.6F Z',
                            100 + 90 * cos($startAngle),
                            100 + 90 * sin($startAngle),
                            $angle > M_PI ? 1 : 0,
                            100 + 90 * cos($endAngle),
                            100 + 90 * sin($endAngle)
                        );

                        $startAngle = $endAngle;
                    @endphp

                    <path
                        d="{{ $path }}"
                        fill="{{ $row['color'] }}"
                        stroke="white"
                        stroke-width="1"
                    >
                        <title>
                            {{ $row['text'] }}:
                            {{ $row['votes_count'] }} balsai
                            ({{ $row['percent'] }}%)
                        </title>
                    </path>
                @endif
            @endif
        @endforeach
    </svg>

    <ul
        class="list-group list-group-flush"
        aria-label="Diagramos paaiškinimai"
    >
        @foreach ($resultRows as $row)
            <li
                class="list-group-item px-0 d-flex justify-content-between align-items-start gap-3"
                data-option-id="{{ $row['id'] }}"
                data-votes="{{ $row['votes_count'] }}"
                data-percent="{{ $row['percent'] }}"
            >
                <span>
                    <span
                        class="d-inline-block rounded me-2"
                        aria-hidden="true"
                        style="width: 12px; height: 12px; background-color: {{ $row['color'] }};"
                    ></span>

                    <strong>{{ $row['text'] }}</strong>

                    @if (isset($selectedOptionId) && $row['id'] == $selectedOptionId)
                        <small class="text-primary d-block ms-4">
                            Tavo balsas
                        </small>
                    @endif
                </span>

                <span class="text-muted text-nowrap">
                    {{ $row['votes_count'] }} balsai
                    ({{ $row['percent'] }}%)
                </span>
            </li>
        @endforeach
    </ul>

</figure>
