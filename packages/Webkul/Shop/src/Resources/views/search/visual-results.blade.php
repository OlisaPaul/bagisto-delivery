<div class="mt-8">
    <h3 class="text-2xl font-medium max-sm:text-lg">
        @lang('shop::app.search.visual-matches')
    </h3>

    <v-visual-search-results
        :products='@json($visualProducts)'
    >
        <div class="mt-6">
            <div class="shimmer mb-5 h-8 w-48"></div>

            <div class="grid grid-cols-3 gap-8 max-1060:grid-cols-2 max-md:gap-x-4 max-md:gap-y-5">
                <x-shop::shimmer.products.cards.grid count="3" />
            </div>
        </div>
    </v-visual-search-results>
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-visual-search-results-template"
    >
        <div
            class="mt-6"
            v-if="products.length"
        >
            <div class="grid grid-cols-3 gap-8 max-1060:grid-cols-2 max-md:mt-4 max-md:gap-x-4 max-md:gap-y-5">
                <x-shop::products.card
                    ::mode="'grid'"
                    v-for="product in products"
                    :navigation-link="route('shop.search.index')"
                />
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-visual-search-results', {
            template: '#v-visual-search-results-template',

            props: {
                products: {
                    type: Array,
                    default: () => [],
                },
            },
        });
    </script>
@endPushOnce
