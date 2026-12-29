@include('auth.forgot-password', [
    'heading' => app('tenant')->name,
    'subheading' => 'Reset your store owner / staff password',
    'emailRoute' => 'client.password.email',
    'loginRoute' => 'client.login',
])
