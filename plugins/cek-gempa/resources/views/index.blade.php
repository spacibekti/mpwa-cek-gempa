<x-layout-dashboard>
    <x-slot name="title">{{ __('cek-gempa::messages.title') }}</x-slot>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('plugins/cek-gempa/css/cek-gempa.css') }}">
    @endpush

    <div class="container-xl">
        <div class="page-header d-print-none">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="page-title">
                        <i class="ti tabler-map-pin me-2 text-danger"></i>
                        {{ __('cek-gempa::messages.title') }}
                    </h2>
                    <div class="text-muted mt-1">{{ __('cek-gempa::messages.subtitle') }}</div>
                </div>
            </div>
        </div>

        <div class="page-body">

            {{-- No device selected alert --}}
            @if (!$deviceId)
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="ti tabler-alert-triangle me-2"></i>
                    {{ __('cek-gempa::messages.please_select_device') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @else

                {{-- Earthquake Info Card --}}
                <div class="row row-cards mb-4">
                    <div class="col-12">
                        <div class="card" id="gempa-card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="ti tabler-activity me-2 text-danger"></i>
                                    {{ __('cek-gempa::messages.latest_quake') }}
                                </h3>
                                <div class="card-options">
                                    <button class="btn btn-sm btn-outline-danger" id="btn-refresh">
                                        <i class="ti tabler-refresh me-1" id="refresh-icon"></i>
                                        {{ __('cek-gempa::messages.refresh') }}
                                    </button>
                                </div>
                            </div>
                            <div class="card-body" id="gempa-body">
                                @if ($gempa)
                                    @include('cek-gempa::partials.gempa-info', ['gempa' => $gempa])
                                @else
                                    <div class="text-center text-muted py-4" id="no-data">
                                        <i class="ti tabler-satellite-off" style="font-size: 3rem;"></i>
                                        <p class="mt-2">{{ __('cek-gempa::messages.no_data') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Row: Auto-send settings + Target list --}}
                <div class="row row-cards">

                    {{-- Auto-send Settings --}}
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="ti tabler-settings me-2"></i>
                                    {{ __('cek-gempa::messages.auto_send_settings') }}
                                </h3>
                            </div>
                            <div class="card-body">
                                <form id="form-state">
                                    @csrf
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                id="auto_send" name="auto_send" value="1"
                                                {{ $state && $state->auto_send ? 'checked' : '' }}>
                                            <label class="form-check-label" for="auto_send">
                                                {{ __('cek-gempa::messages.auto_send') }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">{{ __('cek-gempa::messages.poll_interval') }}</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="poll_interval"
                                                id="poll_interval"
                                                value="{{ $state ? $state->poll_interval : 60 }}"
                                                min="20" max="600">
                                            <span class="input-group-text">{{ __('cek-gempa::messages.seconds') }}</span>
                                        </div>
                                        <div class="form-hint">{{ __('cek-gempa::messages.poll_interval_hint') }}</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="ti tabler-device-floppy me-1"></i>
                                        {{ __('cek-gempa::messages.save_settings') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Targets management --}}
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="ti tabler-users me-2"></i>
                                    {{ __('cek-gempa::messages.targets') }}
                                </h3>
                            </div>
                            <div class="card-body">

                                {{-- Add target form --}}
                                <form id="form-add-target" class="mb-4">
                                    @csrf
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <input type="text" class="form-control" name="name"
                                                placeholder="{{ __('cek-gempa::messages.target_name_placeholder') }}">
                                        </div>
                                        <div class="col-md-3">
                                            <select class="form-select" name="type" id="target-type">
                                                <option value="personal">{{ __('cek-gempa::messages.type_personal') }}</option>
                                                <option value="group">{{ __('cek-gempa::messages.type_group') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="target" id="target-input"
                                                    placeholder="{{ __('cek-gempa::messages.target_placeholder') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="ti tabler-plus"></i>
                                                {{ __('cek-gempa::messages.add') }}
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Group picker row --}}
                                    <div class="row g-2 mt-1 d-none" id="group-picker-row">
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-outline-secondary" id="btn-load-groups">
                                                <i class="ti tabler-refresh me-1" id="groups-icon"></i>
                                                {{ __('cek-gempa::messages.load_groups') }}
                                            </button>
                                        </div>
                                        <div class="col-md-8">
                                            <select class="form-select" id="group-select">
                                                <option value="">{{ __('cek-gempa::messages.select_group') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                </form>

                                {{-- Target list --}}
                                <div id="target-list">
                                    @include('cek-gempa::partials.target-list', ['targets' => $targets])
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            const routes = {
                refresh: "{{ route('cek-gempa.refresh') }}",
                groups:  "{{ route('cek-gempa.groups') }}",
                targets: "{{ route('cek-gempa.targets.store') }}",
                toggle:  (id) => `/cek-gempa/targets/${id}/toggle`,
                destroy: (id) => `/cek-gempa/targets/${id}`,
            };
            const csrfToken = "{{ csrf_token() }}";
            const i18n = {
                confirm_delete: "{{ __('cek-gempa::messages.confirm_delete') }}",
            };
        </script>
        <script src="{{ asset('plugins/cek-gempa/js/cek-gempa.js') }}"></script>
    @endpush
</x-layout-dashboard>
