@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-checkout-address-form-template"
    >
        <div class="mt-2 max-md:mt-3">
            <x-shop::form.control-group class="hidden">
                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.id'"
                    ::value="address.id"
                />
            </x-shop::form.control-group>

            <!-- Company Name -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label>
                    @lang('shop::app.checkout.onepage.address.company-name')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.company_name'"
                    ::value="address.company_name"
                    :placeholder="trans('shop::app.checkout.onepage.address.company-name')"
                />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.company_name.after') !!}

            <!-- First Name -->
            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.first-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.first_name'"
                        ::value="address.first_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.first-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.first-name')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.first_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.first_name.after') !!}

                <!-- Last Name -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.last-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.last_name'"
                        ::value="address.last_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.last-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.last-name')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.last_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.last_name.after') !!}
            </div>

            <!-- Email -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.email')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="email"
                    ::name="controlName + '.email'"
                    ::value="address.email"
                    rules="required|email"
                    :label="trans('shop::app.checkout.onepage.address.email')"
                    placeholder="email@example.com"
                />

                <x-shop::form.control-group.error ::name="controlName + '.email'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.email.after') !!}

            <!-- Vat ID -->
            <template v-if="controlName=='billing'">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label>
                        @lang('shop::app.checkout.onepage.address.vat-id')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.vat_id'"
                        ::value="address.vat_id"
                        :label="trans('shop::app.checkout.onepage.address.vat-id')"
                        :placeholder="trans('shop::app.checkout.onepage.address.vat-id')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.vat_id'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.vat_id.after') !!}
            </template>

            <!-- Street Address with Autocomplete -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.street-address')
                </x-shop::form.control-group.label>

                <div class="relative">
                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.address.[0]'"
                        ::value="address.address[0]"
                        ::id="controlName + '_address_autocomplete'"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.street-address')"
                        :placeholder="trans('shop::app.checkout.onepage.address.street-address')"
                        @input="onAddressInput"
                        style="padding-right: 45px;"
                    />
                    
                    <!-- Use My Location Button (Inside Input) -->
                    <button
                        type="button"
                        @click="useMyLocation"
                        class="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-blue-600 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="gettingLocation"
                        title="Use my current location"
                    >
                        <span v-if="!gettingLocation" class="text-xl">📍</span>
                        <span v-else class="text-xl">⏳</span>
                    </button>
                </div>

                <x-shop::form.control-group.error
                    class="mb-2"
                    ::name="controlName + '.address.[0]'"
                />

                @if (core()->getConfigData('customer.address.information.street_lines') > 1)
                    @for ($i = 1; $i < core()->getConfigData('customer.address.information.street_lines'); $i++)
                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.address.[{{ $i }}]'"
                            rules="address"
                            :label="trans('shop::app.checkout.onepage.address.street-address')"
                            :placeholder="trans('shop::app.checkout.onepage.address.street-address')"
                        />

                        <x-shop::form.control-group.error
                            class="mb-2"
                            ::name="controlName + '.address.[{{ $i }}]'"
                        />
                    @endfor
                @endif
                
                <!-- Hidden fields for coordinates -->
                <input type="hidden" ::name="controlName + '.latitude'" v-model="coordinates.latitude" />
                <input type="hidden" ::name="controlName + '.longitude'" v-model="coordinates.longitude" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.address.after') !!}

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <!-- Country -->
                <x-shop::form.control-group class="!mb-4">
                    <x-shop::form.control-group.label class="{{ core()->isCountryRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.country')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="select"
                        ::name="controlName + '.country'"
                        ::value="address.country"
                        v-model="selectedCountry"
                        rules="{{ core()->isCountryRequired() ? 'required' : '' }}"
                        :label="trans('shop::app.checkout.onepage.address.country')"
                        :placeholder="trans('shop::app.checkout.onepage.address.country')"
                    >
                        <option value="">
                            @lang('shop::app.checkout.onepage.address.select-country')
                        </option>

                        <option
                            v-for="country in countries"
                            :value="country.code"
                        >
                            @{{ country.name }}
                        </option>
                    </x-shop::form.control-group.control>

                    <x-shop::form.control-group.error ::name="controlName + '.country'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.country.after') !!}

                <!-- State -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ core()->isStateRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.state')
                    </x-shop::form.control-group.label>

                    <template v-if="states">
                        <template v-if="haveStates">
                            <x-shop::form.control-group.control
                                type="select"
                                ::name="controlName + '.state'"
                                rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                                ::value="address.state"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                            >
                                <option value="">
                                    @lang('shop::app.checkout.onepage.address.select-state')
                                </option>

                                <option
                                    v-for='(state, index) in states[selectedCountry]'
                                    :value="state.code"
                                >
                                    @{{ state.default_name }}
                                </option>
                            </x-shop::form.control-group.control>
                        </template>

                        <template v-else>
                            <x-shop::form.control-group.control
                                type="text"
                                ::name="controlName + '.state'"
                                ::value="address.state"
                                rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                            />
                        </template>
                    </template>

                    <x-shop::form.control-group.error ::name="controlName + '.state'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.state.after') !!}
            </div>

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <!-- City -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.city')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.city'"
                        ::value="address.city"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.city')"
                        :placeholder="trans('shop::app.checkout.onepage.address.city')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.city'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.city.after') !!}

                <!-- Postcode -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ core()->isPostCodeRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.postcode')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.postcode'"
                        ::value="address.postcode"
                        rules="{{ core()->isPostCodeRequired() ? 'required' : '' }}|postcode"
                        :label="trans('shop::app.checkout.onepage.address.postcode')"
                        :placeholder="trans('shop::app.checkout.onepage.address.postcode')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.postcode'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.postcode.after') !!}
            </div>

            <!-- Phone Number -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.telephone')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.phone'"
                    ::value="address.phone"
                    rules="required|phone"
                    :label="trans('shop::app.checkout.onepage.address.telephone')"
                    :placeholder="trans('shop::app.checkout.onepage.address.telephone')"
                />

                <x-shop::form.control-group.error ::name="controlName + '.phone'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.phone.after') !!}
        </div>
    </script>

    <script type="module">
        app.component('v-checkout-address-form', {
            template: '#v-checkout-address-form-template',

            props: {
                controlName: {
                    type: String,
                    required: true,
                },

                address: {
                    type: Object,

                    default: () => ({
                        id: 0,
                        company_name: '',
                        first_name: '',
                        last_name: '',
                        email: '',
                        address: [],
                        country: '',
                        state: '',
                        city: '',
                        postcode: '',
                        phone: '',
                    }),
                },
            },

            data() {
                return {
                    selectedCountry: this.address.country,

                    countries: [],

                    states: null,
                    
                    coordinates: {
                        latitude: this.address.latitude || null,
                        longitude: this.address.longitude || null,
                    },
                    
                    autocomplete: null,
                    gettingLocation: false,
                }
            },

            computed: {
                haveStates() {
                    return !! this.states[this.selectedCountry]?.length;
                },
            },

            mounted() {
                this.getCountries();

                this.getStates();
                
                this.initAutocomplete();
            },

            methods: {
                initAutocomplete() {
                    // Wait for Google Maps to load
                    if (typeof google === 'undefined' || !google.maps) {
                        window.addEventListener('google-maps-loaded', () => {
                            this.setupAutocomplete();
                        });
                    } else {
                        this.setupAutocomplete();
                    }
                },
                
                setupAutocomplete() {
                    const inputId = this.controlName + '_address_autocomplete';
                    const input = document.getElementById(inputId);
                    
                    if (!input || !google.maps.places) {
                        return;
                    }
                    
                    // Initialize autocomplete with Nigeria bias
                    this.autocomplete = new google.maps.places.Autocomplete(input, {
                        componentRestrictions: { country: 'ng' }, // Restrict to Nigeria
                        fields: ['address_components', 'geometry', 'formatted_address'],
                        types: ['address']
                    });
                    
                    // Listen for place selection
                    this.autocomplete.addListener('place_changed', () => {
                        this.onPlaceSelected();
                    });
                },
                
                onPlaceSelected() {
                    const place = this.autocomplete.getPlace();
                    
                    if (!place.geometry) {
                        return;
                    }
                    
                    // Extract coordinates
                    this.coordinates.latitude = place.geometry.location.lat();
                    this.coordinates.longitude = place.geometry.location.lng();
                    
                    // CRITICAL: Update the address field with formatted address
                    // This ensures the full address is saved, not just what was typed
                    if (place.formatted_address) {
                        // Update Vue model directly
                        if (!this.address.address) {
                            this.address.address = [];
                        }
                        this.address.address[0] = place.formatted_address;
                        
                        // Also update the input field to ensure sync
                        const inputId = this.controlName + '_address_autocomplete';
                        const input = document.getElementById(inputId);
                        if (input) {
                            input.value = place.formatted_address;
                            // Trigger input event to ensure Vue picks it up
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    }
                    
                    // Parse address components
                    const components = {};
                    place.address_components.forEach(component => {
                        const types = component.types;
                        if (types.includes('locality')) {
                            components.city = component.long_name;
                        } else if (types.includes('administrative_area_level_1')) {
                            components.state = component.long_name;
                        } else if (types.includes('country')) {
                            components.country = component.short_name;
                        } else if (types.includes('postal_code')) {
                            components.postcode = component.long_name;
                        }
                    });
                    
                    // Auto-fill form fields
                    this.$nextTick(() => {
                        if (components.city) {
                            this.address.city = components.city;
                            const cityInput = document.querySelector(`[name="${this.controlName}.city"]`);
                            if (cityInput) {
                                cityInput.value = components.city;
                                cityInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        }
                        
                        if (components.state) {
                            this.selectedCountry = components.country || 'NG';
                            this.address.state = components.state;
                            const stateInput = document.querySelector(`[name="${this.controlName}.state"]`);
                            if (stateInput) {
                                stateInput.value = components.state;
                                stateInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        }
                        
                        if (components.postcode) {
                            this.address.postcode = components.postcode;
                            const postcodeInput = document.querySelector(`[name="${this.controlName}.postcode"]`);
                            if (postcodeInput) {
                                postcodeInput.value = components.postcode;
                                postcodeInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        }
                        
                        if (components.country) {
                            this.address.country = components.country;
                        }
                    });
                },
                
                useMyLocation() {
                    if (!navigator.geolocation) {
                        alert('Geolocation is not supported by your browser');
                        return;
                    }
                    
                    this.gettingLocation = true;
                    
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            this.coordinates.latitude = position.coords.latitude;
                            this.coordinates.longitude = position.coords.longitude;
                            
                            // Reverse geocode to get address
                            this.reverseGeocode(position.coords.latitude, position.coords.longitude);
                        },
                        (error) => {
                            this.gettingLocation = false;
                            alert('Unable to get your location: ' + error.message);
                        }
                    );
                },
                
                reverseGeocode(lat, lng) {
                    if (!google.maps) {
                        this.gettingLocation = false;
                        return;
                    }
                    
                    const geocoder = new google.maps.Geocoder();
                    const latlng = { lat: lat, lng: lng };
                    
                    geocoder.geocode({ location: latlng }, (results, status) => {
                        this.gettingLocation = false;
                        
                        if (status === 'OK' && results[0]) {
                            const place = results[0];
                            
                            // Fill address field - Update Vue model AND input
                            if (place.formatted_address) {
                                // Update Vue model
                                if (!this.address.address) {
                                    this.address.address = [];
                                }
                                this.address.address[0] = place.formatted_address;
                                
                                // Update input field
                                const addressInput = document.getElementById(this.controlName + '_address_autocomplete');
                                if (addressInput) {
                                    addressInput.value = place.formatted_address;
                                    addressInput.dispatchEvent(new Event('input', { bubbles: true }));
                                }
                            }
                            
                            // Parse and fill other fields
                            const components = {};
                            place.address_components.forEach(component => {
                                const types = component.types;
                                if (types.includes('locality')) {
                                    components.city = component.long_name;
                                } else if (types.includes('administrative_area_level_1')) {
                                    components.state = component.long_name;
                                } else if (types.includes('country')) {
                                    components.country = component.short_name;
                                } else if (types.includes('postal_code')) {
                                    components.postcode = component.long_name;
                                }
                            });
                            
                            // Auto-fill form fields
                            this.$nextTick(() => {
                                if (components.city) {
                                    this.address.city = components.city;
                                    const cityInput = document.querySelector(`[name="${this.controlName}.city"]`);
                                    if (cityInput) {
                                        cityInput.value = components.city;
                                        cityInput.dispatchEvent(new Event('input', { bubbles: true }));
                                    }
                                }
                                
                                if (components.state) {
                                    this.selectedCountry = components.country || 'NG';
                                    this.address.state = components.state;
                                    const stateInput = document.querySelector(`[name="${this.controlName}.state"]`);
                                    if (stateInput) {
                                        stateInput.value = components.state;
                                        stateInput.dispatchEvent(new Event('input', { bubbles: true }));
                                    }
                                }
                                
                                if (components.postcode) {
                                    this.address.postcode = components.postcode;
                                    const postcodeInput = document.querySelector(`[name="${this.controlName}.postcode"]`);
                                    if (postcodeInput) {
                                        postcodeInput.value = components.postcode;
                                        postcodeInput.dispatchEvent(new Event('input', { bubbles: true }));
                                    }
                                }
                                
                                if (components.country) {
                                    this.address.country = components.country;
                                }
                            });
                        }
                    });
                },
                
                onAddressInput() {
                    // This method is called when user types in address field
                    // Autocomplete will handle suggestions automatically
                },

                getCountries() {
                    this.$axios.get("{{ route('shop.api.core.countries') }}")
                        .then(response => {
                            this.countries = response.data.data;
                        })
                        .catch(() => {});
                },

                getStates() {
                    this.$axios.get("{{ route('shop.api.core.states') }}")
                        .then(response => {
                            this.states = response.data.data;
                        })
                        .catch(() => {});
                },
            }
        });
    </script>
@endPushOnce
