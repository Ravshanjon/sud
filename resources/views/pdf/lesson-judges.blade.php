<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: sans-serif;
            font-size: 13px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #444;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #f5f5f5;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .status-bad {
            color: red;
            font-weight: bold;
        }

        .status-good {
            color: green;
            font-weight: bold;

        }

    </style>
</head>
<body>

<h2>Малака ошириши керак бўлган судьялар рўйхати</h2>

<table>
    <thead>
    <tr>
        <th>№</th>
        <th>Судья</th>
        <th>Иш жойи</th>
        <th>Муддати</th>
        <th>Тайинланган сана</th>
        <th>Охирги малака</th>
        <th>Ҳолат</th>
    </tr>
    </thead>

    <tbody>
    @foreach ($records as $i => $rec)
        @php
            $judge = $rec->judges;
            $stage = $judge->working_place;
            $last  = \App\Models\AcademicQualification::where('judge_id', $judge->id)
                        ->latest('end_date')
                        ->first();
            $status = app(\App\Filament\Pages\LessonJudges::class)
                        ->trainingStatus($rec);
        @endphp

        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $judge?->full_name }}</td>
            <td>{{ $stage?->working_place ?? '—' }}</td>

            <td>
                @switch($rec->durations_id)
                    @case(1) 5 йил @break
                    @case(2) 10 йил @break
                    @case(6) Муддатсиз @break
                    @default —
                @endswitch
            </td>

            <td>{{ \Carbon\Carbon::parse($rec->start_date)->format('d.m.Y') }}</td>

            <td>
                @if($last)
                    {{ \Carbon\Carbon::parse($last->end_date)->format('d.m.Y') }}
                @else
                    Малака оширмаган
                @endif
            </td>

            <td class="{{ str_contains($status, 'шарт') ? 'status-bad' : 'status-good' }}">
                {{ $status }}
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

</body>
</html>
