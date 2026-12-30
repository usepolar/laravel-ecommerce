<button
  x-data="{ count: 0 }"
  x-on:update-cart-count.window="count = $event.detail.count"
  x-on:click="$dispatch('toggle-cart')"
  :aria-label="@js(__('Shopping Cart')) + ` (${count})`"
  class="flex items-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-black"
>
  <x-ecommerce::icons.shopping-bag
    class="w-6 h-6 mr-2"
    role="presentation"
  />
  <span
    x-text="count"
    class="leading-none -mb-1"
    aria-hidden="true"
  ></span>
</button>
