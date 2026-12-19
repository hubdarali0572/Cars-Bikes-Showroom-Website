<?php

return [

    'accepted' => ':attribute فیلڈ کو قبول کرنا ضروری ہے۔',
    'array' => ':attribute فیلڈ ایک فہرست ہونی چاہیے۔',
    'confirmed' => ':attribute کی تصدیق مطابقت نہیں رکھتی۔',
    'current_password' => 'پاس ورڈ غلط ہے۔',
    'email' => ':attribute فیلڈ ایک درست ای میل ایڈریس ہونی چاہیے۔',
    'exists' => 'منتخب کردہ :attribute غلط ہے۔',
    'in' => 'منتخب کردہ :attribute غلط ہے۔',
    'max' => [
        'string' => ':attribute فیلڈ :max حروف سے زیادہ نہیں ہونی چاہیے۔',
        'file' => ':attribute فیلڈ :max کلو بائٹ سے بڑی نہیں ہونی چاہیے۔',
        'array' => ':attribute فیلڈ میں :max اشیاء سے زیادہ نہیں ہونی چاہئیں۔',
        'numeric' => ':attribute فیلڈ :max سے بڑی نہیں ہونی چاہیے۔',
    ],
    'min' => [
        'string' => ':attribute فیلڈ کم از کم :min حروف کی ہونی چاہیے۔',
        'array' => ':attribute فیلڈ میں کم از کم :min اشیاء ہونی چاہئیں۔',
        'numeric' => ':attribute فیلڈ کم از کم :min کی ہونی چاہیے۔',
        'file' => ':attribute فیلڈ کم از کم :min کلو بائٹ کی ہونی چاہیے۔',
    ],
    'numeric' => ':attribute فیلڈ ایک عدد ہونی چاہیے۔',
    'required' => ':attribute فیلڈ لازمی ہے۔',
    'string' => ':attribute فیلڈ متن ہونی چاہیے۔',
    'unique' => ':attribute پہلے ہی استعمال ہو چکا ہے۔',
    'image' => ':attribute فیلڈ ایک تصویر ہونی چاہیے۔',

    'attributes' => [
        'name' => 'نام',
        'email' => 'ای میل',
        'password' => 'پاس ورڈ',
        'password_confirmation' => 'پاس ورڈ کی تصدیق',
        'current_password' => 'موجودہ پاس ورڈ',
        'role_id' => 'کردار',
        'permissions' => 'اجازتیں',
        'image' => 'تصویر',
        'locale' => 'زبان',
        'g-recaptcha-response' => 'کیپچا',
    ],

    'custom' => [
        'payment' => [
            'positive' => 'ادائیگی کی رقم صفر سے زیادہ ہونی چاہیے۔',
            'exceeds_due' => 'ادائیگی باقی قابلِ ادائیگی رقم سے زیادہ نہیں ہو سکتی۔',
        ],
        'permissions' => [
            'required' => 'براہ کرم اس کردار کے لیے کم از کم ایک اجازت منتخب کریں۔',
        ],
        'name' => [
            'unique' => 'یہ کردار کا نام پہلے ہی موجود ہے۔',
        ],
        'g-recaptcha-response' => [
            'required' => 'براہ کرم کیپچا مکمل کریں۔',
        ],
    ],
];
