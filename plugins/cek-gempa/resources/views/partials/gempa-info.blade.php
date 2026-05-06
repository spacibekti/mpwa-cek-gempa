<div class="row">
    {{-- Left: data details --}}
    <div class="col-md-8">
        <table class="table table-borderless table-sm mb-0">
            <tbody>
                <tr>
                    <th class="text-muted" style="width:160px;">
                        <i class="ti tabler-calendar me-1"></i>{{ __('cek-gempa::messages.date_time') }}
                    </th>
                    <td class="fw-semibold">{{ $gempa['datetime'] }}</td>
                </tr>
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-wave-sine me-1"></i>{{ __('cek-gempa::messages.magnitude') }}
                    </th>
                    <td>
                        <span class="badge bg-danger fs-6">M {{ $gempa['magnitude'] }}</span>
                    </td>
                </tr>
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-arrow-down me-1"></i>{{ __('cek-gempa::messages.depth') }}
                    </th>
                    <td>{{ $gempa['kedalaman'] }}</td>
                </tr>
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-map-pin me-1"></i>{{ __('cek-gempa::messages.coordinates') }}
                    </th>
                    <td>{{ $gempa['lintang'] }}, {{ $gempa['bujur'] }}</td>
                </tr>
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-map-2 me-1"></i>{{ __('cek-gempa::messages.region') }}
                    </th>
                    <td>{{ $gempa['wilayah'] }}</td>
                </tr>
                @if($gempa['potensi'])
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-alert-triangle me-1 text-warning"></i>{{ __('cek-gempa::messages.potential') }}
                    </th>
                    <td class="text-warning fw-semibold">{{ $gempa['potensi'] }}</td>
                </tr>
                @endif
                @if($gempa['dirasakan'])
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-hand-stop me-1"></i>{{ __('cek-gempa::messages.felt') }}
                    </th>
                    <td>{{ $gempa['dirasakan'] }}</td>
                </tr>
                @endif
                @if($gempa['maps_url'])
                <tr>
                    <th class="text-muted">
                        <i class="ti tabler-external-link me-1"></i>{{ __('cek-gempa::messages.maps') }}
                    </th>
                    <td>
                        <a href="{{ $gempa['maps_url'] }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti tabler-map me-1"></i>{{ __('cek-gempa::messages.view_on_maps') }}
                        </a>
                    </td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>

    {{-- Right: shakemap --}}
    @if($gempa['shakemap'])
    <div class="col-md-4 text-center">
        <p class="text-muted small mb-1">{{ __('cek-gempa::messages.shakemap') }}</p>
        <a href="{{ $gempa['shakemap'] }}" target="_blank">
            <img src="{{ $gempa['shakemap'] }}" alt="Shakemap" class="img-fluid rounded shadow-sm shakemap-img">
        </a>
    </div>
    @endif
</div>
