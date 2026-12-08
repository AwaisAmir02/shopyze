@include('auth.reset-password', [
    'heading' => 'Shopyze Super Admin',
    'subheading' => 'Choose a new password',
    'accent' => 'indigo',
    'updateRoute' => 'admin.password.update',
    'loginRoute' => 'admin.login',
])
