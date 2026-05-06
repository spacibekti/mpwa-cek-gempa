@if($targets->isEmpty())
    <div class="text-center text-muted py-3" id="empty-targets">
        <i class="ti tabler-inbox" style="font-size:2rem;"></i>
        <p class="mt-1 mb-0">{{ __('cek-gempa::messages.no_targets') }}</p>
    </div>
@else
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('cek-gempa::messages.target_name') }}</th>
                    <th>{{ __('cek-gempa::messages.target_type') }}</th>
                    <th>{{ __('cek-gempa::messages.target_value') }}</th>
                    <th>{{ __('cek-gempa::messages.status') }}</th>
                    <th>{{ __('cek-gempa::messages.actions') }}</th>
                </tr>
            </thead>
            <tbody id="targets-tbody">
                @foreach($targets as $target)
                    <tr id="target-row-{{ $target->id }}">
                        <td>{{ $target->name ?: '—' }}</td>
                        <td>
                            @if($target->type === 'group')
                                <span class="badge bg-blue-lt"><i class="ti tabler-users me-1"></i>{{ __('cek-gempa::messages.type_group') }}</span>
                            @else
                                <span class="badge bg-green-lt"><i class="ti tabler-user me-1"></i>{{ __('cek-gempa::messages.type_personal') }}</span>
                            @endif
                        </td>
                        <td><code>{{ $target->target }}</code></td>
                        <td>
                            <button class="btn btn-sm btn-toggle-status {{ $target->status === 'active' ? 'btn-success' : 'btn-outline-secondary' }}"
                                data-id="{{ $target->id }}">
                                @if($target->status === 'active')
                                    <i class="ti tabler-check me-1"></i>{{ __('cek-gempa::messages.active') }}
                                @else
                                    <i class="ti tabler-minus me-1"></i>{{ __('cek-gempa::messages.inactive') }}
                                @endif
                            </button>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-danger btn-delete-target" data-id="{{ $target->id }}">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
