<?php

return [

    'accepted' => 'Fältet :attribute måste accepteras.',
    'array' => 'Fältet :attribute måste vara en lista.',
    'confirmed' => 'Bekräftelsen av :attribute stämmer inte överens.',
    'current_password' => 'Lösenordet är felaktigt.',
    'email' => 'Fältet :attribute måste vara en giltig e-postadress.',
    'exists' => 'Det valda värdet för :attribute är ogiltigt.',
    'in' => 'Det valda värdet för :attribute är ogiltigt.',
    'max' => [
        'string' => 'Fältet :attribute får inte vara längre än :max tecken.',
        'file' => 'Fältet :attribute får inte vara större än :max kilobyte.',
        'array' => 'Fältet :attribute får inte innehålla fler än :max objekt.',
        'numeric' => 'Fältet :attribute får inte vara större än :max.',
    ],
    'min' => [
        'string' => 'Fältet :attribute måste vara minst :min tecken.',
        'array' => 'Fältet :attribute måste innehålla minst :min objekt.',
        'numeric' => 'Fältet :attribute måste vara minst :min.',
        'file' => 'Fältet :attribute måste vara minst :min kilobyte.',
    ],
    'numeric' => 'Fältet :attribute måste vara ett nummer.',
    'required' => 'Fältet :attribute är obligatoriskt.',
    'string' => 'Fältet :attribute måste vara text.',
    'unique' => ':attribute är redan upptaget.',
    'image' => 'Fältet :attribute måste vara en bild.',

    'attributes' => [
        'name' => 'namn',
        'email' => 'e-postadress',
        'password' => 'lösenord',
        'password_confirmation' => 'lösenordsbekräftelse',
        'current_password' => 'nuvarande lösenord',
        'role_id' => 'roll',
        'permissions' => 'behörigheter',
        'image' => 'bild',
        'locale' => 'språk',
        'g-recaptcha-response' => 'captcha',
    ],

    'custom' => [
        'permissions' => [
            'required' => 'Välj minst en behörighet för den här rollen.',
        ],
        'name' => [
            'unique' => 'Det här rollnamnet finns redan.',
        ],
        'g-recaptcha-response' => [
            'required' => 'Slutför captcha.',
        ],
    ],
];