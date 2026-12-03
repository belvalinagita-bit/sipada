{{--
    Pilihan tahun yang langsung pindah halaman.
    Butuh: $years, $year, $route (nama route), $params (parameter sebelum tahun).
    Opsional: $after (parameter sesudah tahun), $query (query string yang ikut dibawa, mis. rentang diagram)
--}}
<label class="year-filter">Tahun
    <select onchange="location.href = this.value" aria-label="Ganti tahun" data-yearpicker>
        @foreach ($years as $y)
            <option value="{{ route($route, array_merge($params, [$y], $after ?? []) + ($query ?? [])) }}" @selected($y == $year)>{{ $y }}</option>
        @endforeach
    </select>
</label>
