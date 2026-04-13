@extends('admin::layouts.content')

@section('page_title')
    {{ __('nigeria-delivery::app.admin.deliveries.title') }}
@stop

@section('content')
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h1>{{ __('nigeria-delivery::app.admin.deliveries.title') }}</h1>
            </div>
        </div>

        <div class="page-content">
            <div class="table">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.id') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.order-id') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.courier') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.tracking-id') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.status') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.rider') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.estimated-delivery') }}</th>
                            <th>{{ __('nigeria-delivery::app.admin.deliveries.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($deliveries as $delivery)
                            <tr>
                                <td>{{ $delivery->id }}</td>
                                <td>#{{ $delivery->order->increment_id }}</td>
                                <td>{{ ucfirst($delivery->courier_name) }}</td>
                                <td>{{ $delivery->tracking_id ?? '-' }}</td>
                                <td>
                                    <span class="badge badge-{{ $delivery->status }}">
                                        {{ ucfirst(str_replace('_', ' ', $delivery->status)) }}
                                    </span>
                                </td>
                                <td>
                                    {{ $delivery->assigned_rider_name ?? '-' }}<br>
                                    <small>{{ $delivery->rider_phone }}</small>
                                </td>
                                <td>{{ $delivery->estimated_delivery_at ? $delivery->estimated_delivery_at : '-' }}</td>
                                <td>
                                    <a href="{{ route('admin.deliveries.edit', $delivery->id) }}" class="btn btn-sm btn-primary">
                                        {{ __('nigeria-delivery::app.admin.deliveries.edit') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                
                {{ $deliveries->links() }}
            </div>
        </div>
    </div>
@stop
