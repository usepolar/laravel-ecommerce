@props(['order'])

@push('scripts')

<script src="https://js.stripe.com/v3/"></script>

<script>
(() => {
  const errorText = @js(__('Something went wrong. Try again in a few minutes.'));
  const form = document.getElementById('shipping-form');
  const payButton = document.getElementById('pay');
  const cardError = document.getElementById('card-error');
  const expressError = document.getElementById('express-error');
  const component = name => Livewire.getByName(name)[0];
  const hideExpress = () => document.getElementById('express-checkout').hidden = true;

  // Before Stripe: if it fails, the browser would send the data in the URL.
  form.addEventListener('submit', event => event.preventDefault());

  if (! window.Stripe) {
    hideExpress();
    form.addEventListener('submit', () => showError(cardError, errorText));

    return;
  }

  const stripe = Stripe(@js(config('ecommerce.key')), {
    locale: @js(config('ecommerce.stripe_fallback_locales')[app()->getLocale()] ?? app()->getLocale()),
  });

  let paying = false;

  function showError(element, message) {
    element.textContent = message;
    element.scrollIntoView({ block: 'center' });
  }

  function orderPaid(email) {
    window.dispatchEvent(new CustomEvent('order-paid', { detail: { email } }));
  }

  /** One payment at a time, with the card or with a wallet. */
  async function pay(charge, fail) {
    if (paying) return;

    paying = payButton.disabled = true;
    cardError.textContent = expressError.textContent = '';

    try {
      await charge();
    } catch (exception) {
      console.error(exception);
      fail(errorText);
    }

    paying = payButton.disabled = false;
  }

  /** The secret of the payment, or null if there is something to review. */
  async function startPayment(sendAddress) {
    // The cart may have changed in another tab.
    if (! await component('ecommerce.checkout-review').confirm()) {
      window.dispatchEvent(new CustomEvent('order-changed'));

      return null;
    }

    return await sendAddress(component('ecommerce.checkout-shipping'));
  }

  // The card

  const style = {
    base: {
      fontSize: '16px',
      lineHeight: '24px',
      '::placeholder': { color: '#9ca3af' },
    },
  };

  const classes = {
    base: 'StripeElementInput',
    focus: 'StripeElementInput--focus',
    invalid: 'StripeElementInput--invalid',
  };

  const cardElements = stripe.elements();
  const card = cardElements.create('cardNumber', { style, classes, showIcon: true });

  card.mount('#cardNumber-element');
  cardElements.create('cardExpiry', { style, classes }).mount('#cardExpiry-element');
  cardElements.create('cardCvc', { style, classes }).mount('#cardCvc-element');

  card.on('change', event => cardError.textContent = event.error?.message ?? '');

  form.addEventListener('submit', event => {
    const { name, email } = Object.fromEntries(new FormData(event.target));
    const fail = message => showError(cardError, message);

    pay(async () => {
      const secret = await startPayment(shipping => shipping.submit());

      if (! secret) {
        document.querySelector('#shipping-form [aria-invalid=true]')?.focus();
        document.querySelector('#shipping-form [role=alert]')?.scrollIntoView({ block: 'center' });

        return;
      }

      const { error } = await stripe.confirmCardPayment(secret, {
        payment_method: { card, billing_details: { name, email } },
      });

      if (error) {
        card.focus();
        fail(error.message);

        return;
      }

      orderPaid(email);
    }, fail);
  });

  // The wallets: Apple Pay and Google Pay

  const expressElements = stripe.elements({
    mode: 'payment',
    amount: {{ $order->total }},
    currency: @js(strtolower(config('ecommerce.currency'))),
  });

  const express = expressElements.create('expressCheckout', {
    emailRequired: true,
    phoneNumberRequired: true,
    shippingAddressRequired: true,
    @if ($countries = config('ecommerce.countries'))
    allowedShippingCountries: @js(array_values($countries)),
    @endif
    shippingRates: [{ id: 'shipping', displayName: @js(__('Shipping')), amount: {{ $order->adjustments_total }} }],
    // Only the logo: Stripe has no Catalan for the text.
    buttonType: { googlePay: 'plain' },
    // Always, also without a card saved: the space for them is already there.
    paymentMethods: { applePay: 'always', googlePay: 'always', amazonPay: 'never', klarna: 'never', link: 'never', paypal: 'never' },
    // In one row, as high as its space.
    buttonHeight: 44,
    layout: { maxColumns: 2, overflow: 'never' },
  });

  express.on('ready', ({ availablePaymentMethods }) => {
    document.getElementById('express-loading').hidden = true;

    if (! availablePaymentMethods) hideExpress();
  });

  express.on('loaderror', hideExpress);

  express.on('confirm', event => {
    if (paying) {
      event.paymentFailed({ reason: 'fail' });

      return;
    }

    const { billingDetails, shippingAddress } = event;

    const fail = message => {
      event.paymentFailed({ reason: 'fail' });
      showError(expressError, message);
    };

    pay(async () => {
      const { error: submitError } = await expressElements.submit();

      if (submitError) {
        fail(submitError.message);

        return;
      }

      let formError;

      const secret = await startPayment(async shipping => {
        const secret = await shipping.express({
          email: billingDetails.email,
          phone: billingDetails.phone,
          name: shippingAddress.name,
          address_line_1: shippingAddress.address.line1,
          address_line_2: shippingAddress.address.line2,
          zip: shippingAddress.address.postal_code,
          city: shippingAddress.address.city,
          state: shippingAddress.address.state,
          country: shippingAddress.address.country,
        });

        formError = document.querySelector('#shipping-form [role=alert]')?.textContent.trim();

        return secret;
      });

      if (! secret) {
        // The form is further down: its error is also shown by the buttons.
        formError ? fail(formError) : event.paymentFailed({ reason: 'fail' });

        return;
      }

      const { error } = await stripe.confirmPayment({
        elements: expressElements,
        clientSecret: secret,
        confirmParams: { return_url: @js(route('ecommerce.checkout')) },
        redirect: 'if_required',
      });

      if (error) {
        fail(error.message);

        return;
      }

      orderPaid(billingDetails.email);
    }, fail);
  });

  window.addEventListener('total-updated', ({ detail }) => {
    if (detail.amount > 0) expressElements.update({ amount: detail.amount });
  });

  express.mount('#express-checkout-element');
})();
</script>

@endpush
