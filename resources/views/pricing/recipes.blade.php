{{-- Precios base por receta. Con $edit se pintan casillas; sin él, solo los valores. --}}
@php
    $order = \App\Models\Recipe::order();
    $inactive = array_map('mb_strtolower', \App\Models\Recipe::inactiveNames());
    $recipes = collect($table->values['recipes'])
        ->reject(fn ($v, $name) => in_array(mb_strtolower($name), $inactive))
        ->sortBy(fn ($v, $name) => $order[mb_strtolower($name)] ?? count($order));
    $edit ??= false;
    $bands = config('microlotes.model_bands');
@endphp
@foreach (config('microlotes.ny_ranges') as $range => $rangeLabel)
    <h2>NY {{ mb_strtolower($rangeLabel) }}</h2>
    <div class="tw"><table>
        <tr><th>Receta</th>@foreach ($bands as $band)<th class="n">{{ $band }}</th>@endforeach</tr>
        @foreach ($recipes as $name => $prices)
            <tr><td>{{ $name }}</td>
                @foreach ($bands as $i => $band)
                    <td class="n">@if ($edit)<input type="number" step="0.01" name="values[recipes][{{ $name }}][{{ $range }}][{{ $i }}]" value="{{ old("values.recipes.$name.$range.$i", $prices[$range][$i] ?? '') }}" aria-label="{{ $name }} {{ $band }}" style="width:100px">@else{{ ($prices[$range][$i] ?? null) === null ? 'n/a' : n($prices[$range][$i]) }}@endif</td>
                @endforeach
            </tr>
        @endforeach
    </table></div>
@endforeach
