@include('auth.reset-password', [
    'heading' => app('tenant')->name,
    'subheading' => 'Choose a new password',
    'updateRoute' => 'client.password.update',
    'loginRoute' => 'client.login',
])
