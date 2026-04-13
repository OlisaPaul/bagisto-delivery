@extends('admin::layouts.content')

@section('page_title')
    {{ __('nigeria-delivery::app.admin.deliveries.edit') }}
@stop

@section('content')
    <div class="content">
        <form method="POST" action="{{ route('admin.deliveries.update', $delivery->id) }}" @submit.prevent="onSubmit">
            <div class="page-header">
                <div class="page-title">
                    <h1>
                        <i class="icon angle-left-icon back-link" onclick="window.location = '{{ route('admin.deliveries.index') }}'"></i>
                        {{ __('nigeria-delivery::app.admin.deliveries.edit') }} #{{ $delivery->id }}
                    </h1>
                </div>

                <div class="page-action">
                    <button type="submit" class="btn btn-lg btn-primary">
                        {{ __('nigeria-delivery::app.admin.deliveries.save-btn') }}
                    </button>
                </div>
            </div>

            <div class="page-content">
                @csrf
                @method('PUT')

                <div class="control-group">
                    <label for="status" class="required">{{ __('nigeria-delivery::app.admin.deliveries.status') }}</label>
                    <select name="status" class="control" id="status">
                        @foreach (['pending', 'picked', 'shipped', 'out_for_delivery', 'delivered', 'failed'] as $status)
                            <option value="{{ $status }}" {{ $delivery->status == $status ? 'selected' : '' }}>
                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>
        </form>
        
        <div class="page-content" style="margin-top: 20px;">
             <h3>{{ __('nigeria-delivery::app.admin.deliveries.reassign-rider') }}</h3>
             <form method="POST" action="{{ route('admin.deliveries.reassign', $delivery->id) }}">
                @csrf
                
                <div class="control-group">
                    <label for="rider_name">{{ __('nigeria-delivery::app.admin.deliveries.rider') }} Name</label>
                    <input type="text" name="rider_name" class="control" value="{{ $delivery->assigned_rider_name }}">
                </div>
                
                <div class="control-group">
                    <label for="rider_phone">{{ __('nigeria-delivery::app.admin.deliveries.rider') }} Phone</label>
                    <input type="text" name="rider_phone" class="control" value="{{ $delivery->rider_phone }}">
                </div>
                
                <button type="submit" class="btn btn-primary">
                    {{ __('nigeria-delivery::app.admin.deliveries.reassign-rider') }}
                </button>
             </form>
        </div>
    </div>
@stop
