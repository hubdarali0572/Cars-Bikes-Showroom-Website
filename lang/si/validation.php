<?php

return [

    'accepted' => ':attribute فيلڊ قبول ڪرڻ ضروري آهي.',
    'array' => ':attribute فيلڊ هڪ فهرست هئڻ گهرجي.',
    'confirmed' => ':attribute جي تصديق ميل نٿي کائي.',
    'current_password' => 'پاسورڊ غلط آهي.',
    'email' => ':attribute فيلڊ هڪ درست اي ميل پتو هئڻ گهرجي.',
    'exists' => 'چونڊيل :attribute غلط آهي.',
    'in' => 'چونڊيل :attribute غلط آهي.',
    'max' => [
        'string' => ':attribute فيلڊ :max اکرن کان وڌيڪ نه هئڻ گهرجي.',
        'file' => ':attribute فيلڊ :max ڪلو بائيٽ کان وڏي نه هئڻ گهرجي.',
        'array' => ':attribute فيلڊ ۾ :max شين کان وڌيڪ نه هئڻ گهرجن.',
        'numeric' => ':attribute فيلڊ :max کان وڏي نه هئڻ گهرجي.',
    ],
    'min' => [
        'string' => ':attribute فيلڊ گهٽ ۾ گهٽ :min اکرن جي هئڻ گهرجي.',
        'array' => ':attribute فيلڊ ۾ گهٽ ۾ گهٽ :min شيون هئڻ گهرجن.',
        'numeric' => ':attribute فيلڊ گهٽ ۾ گهٽ :min جي هئڻ گهرجي.',
        'file' => ':attribute فيلڊ گهٽ ۾ گهٽ :min ڪلو بائيٽ جي هئڻ گهرجي.',
    ],
    'numeric' => ':attribute فيلڊ هڪ عدد هئڻ گهرجي.',
    'required' => ':attribute فيلڊ لازمي آهي.',
    'string' => ':attribute فيلڊ متن هئڻ گهرجي.',
    'unique' => ':attribute اڳ ۾ ئي استعمال ٿي چڪو آهي.',
    'image' => ':attribute فيلڊ هڪ تصوير هئڻ گهرجي.',

    'attributes' => [
        'name' => 'نالو',
        'email' => 'اي ميل',
        'password' => 'پاسورڊ',
        'password_confirmation' => 'پاسورڊ جي تصديق',
        'current_password' => 'موجوده پاسورڊ',
        'role_id' => 'ڪردار',
        'permissions' => 'اجازتون',
        'image' => 'تصوير',
        'locale' => 'ٻولي',
        'g-recaptcha-response' => 'ڪيپچا',
    ],

    'custom' => [
        'payment' => [
            'positive' => 'ادائيگي جي رقم صفر کان وڌيڪ هجڻ گهرجي.',
            'exceeds_due' => 'ادائيگي باقي رقم کان وڌيڪ نٿي ٿي سگهي.',
        ],
        'permissions' => [
            'required' => 'مهرباني ڪري هن ڪردار لاءِ گهٽ ۾ گهٽ هڪ اجازت چونڊيو.',
        ],
        'name' => [
            'unique' => 'هي ڪردار جو نالو اڳ ۾ ئي موجود آهي.',
        ],
        'g-recaptcha-response' => [
            'required' => 'مهرباني ڪري ڪيپچا مڪمل ڪريو.',
        ],
    ],
];
