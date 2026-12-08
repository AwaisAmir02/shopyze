@include('auth.forgot-password', [
    'heading' => app('tenant')->name,
    'subheading' => 'Reset your store owner / staff password',
    'accent' => 'violet',
    'emailRoute' => 'client.password.email',
    'loginRoute' => 'client.login',
])
