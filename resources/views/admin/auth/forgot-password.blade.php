@include('auth.forgot-password', [
    'heading' => 'Shopyze Super Admin',
    'subheading' => 'Reset your platform administrator password',
    'accent' => 'indigo',
    'emailRoute' => 'admin.password.email',
    'loginRoute' => 'admin.login',
])
