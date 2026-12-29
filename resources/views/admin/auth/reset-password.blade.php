@include('auth.reset-password', [
    'heading' => 'GetShopyze Super Admin',
    'subheading' => 'Choose a new password',
    'updateRoute' => 'admin.password.update',
    'loginRoute' => 'admin.login',
])
