@extends('shop::layouts.master')

@section('page_title')
    {{ __('nigeria-delivery::app.shop.tracking.title') }}
@stop

@section('content-wrapper')
    <div class="account-content">
        <div class="account-layout">
            <div class="account-head" style="margin-bottom: 20px;">
                <span class="back-icon"><a href="{{ route('shop.customer.orders.view', $order->id) }}"><i class="icon icon-menu-back"></i></a></span>
                <span class="account-heading">{{ __('nigeria-delivery::app.shop.tracking.title') }} - Order #{{ $order->increment_id }}</span>
            </div>

            <div class="account-items-list">
                <div class="tracking-info" style="padding: 20px; background: #fff; border: 1px solid #e8e8e8; border-radius: 5px;">
                    <h3>{{ __('nigeria-delivery::app.shop.tracking.status') }}: {{ ucfirst(str_replace('_', ' ', $delivery->status)) }}</h3>
                    <p>
                        <strong>{{ __('nigeria-delivery::app.shop.tracking.courier') }}:</strong> {{ ucfirst($delivery->courier_name) }}<br>
                        <strong>{{ __('nigeria-delivery::app.shop.tracking.rider') }}:</strong> {{ $delivery->assigned_rider_name ?? 'Not assigned' }}<br>
                        <strong>{{ __('nigeria-delivery::app.shop.tracking.estimated-delivery') }}:</strong> {{ $delivery->estimated_delivery_at ? $delivery->estimated_delivery_at : 'Pending' }}
                    </p>

                    <h4 style="margin-top: 30px;">{{ __('nigeria-delivery::app.shop.tracking.history') }}</h4>
                    <div class="timeline" style="margin-top: 20px;">
                        @foreach ($timeline as $step)
                            <div class="timeline-step {{ $step['completed'] ? 'completed' : '' }}" style="display: flex; align-items: center; margin-bottom: 15px;">
                                <div class="step-icon" style="width: 20px; height: 20px; border-radius: 50%; background: {{ $step['completed'] ? '#4CAF50' : '#ddd' }}; margin-right: 15px;"></div>
                                <div class="step-content">
                                    <strong>{{ $step['label'] }}</strong>
                                    @if ($step['timestamp'])
                                        <br><small style="color: #666;">{{ $step['timestamp'] }}</small>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
