@if ($email = config('ecommerce.contact_email'))
<p>{!! __('Any questions? Write to us at :email.', ['email' => '<a href="mailto:'.e($email).'">'.e($email).'</a>']) !!}</p>
@endif
