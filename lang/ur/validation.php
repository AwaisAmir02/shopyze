<?php

// The rules that the storefront's forms use; the rest falls back to English.
return [
    'array' => ':attribute درست نہیں ہے۔',
    'between' => [
        'numeric' => ':attribute :min اور :max کے درمیان ہونا چاہیے۔',
        'string' => ':attribute :min سے :max حروف کا ہونا چاہیے۔',
    ],
    'confirmed' => 'دونوں بار لکھا گیا :attribute ایک جیسا نہیں ہے۔',
    'email' => ':attribute درست ای میل ہونی چاہیے۔',
    'exists' => 'چنا گیا :attribute درست نہیں ہے۔',
    'in' => 'چنا گیا :attribute درست نہیں ہے۔',
    'integer' => ':attribute پورا عدد ہونا چاہیے۔',
    'max' => [
        'array' => ':attribute میں :max سے زیادہ چیزیں نہیں ہو سکتیں۔',
        'numeric' => ':attribute :max سے زیادہ نہیں ہو سکتا۔',
        'string' => ':attribute :max حروف سے لمبا نہیں ہو سکتا۔',
    ],
    'min' => [
        'array' => ':attribute میں کم از کم :min چیزیں ہونی چاہییں۔',
        'numeric' => ':attribute کم از کم :min ہونا چاہیے۔',
        'string' => ':attribute کم از کم :min حروف کا ہونا چاہیے۔',
    ],
    'required' => ':attribute لازمی ہے۔',
    'string' => ':attribute درست نہیں ہے۔',
    'unique' => 'یہ :attribute پہلے سے استعمال میں ہے۔',

    'attributes' => [
        'address' => 'پتہ',
        'body' => 'جائزہ',
        'country_code' => 'ملک',
        'coupon_code' => 'کوپن کوڈ',
        'email' => 'ای میل',
        'gift_card_code' => 'گفٹ کارڈ کا کوڈ',
        'items' => 'چیزیں',
        'name' => 'نام',
        'note' => 'نوٹ',
        'order_number' => 'آرڈر نمبر',
        'password' => 'پاس ورڈ',
        'payment' => 'ادائیگی کا طریقہ',
        'phone' => 'فون نمبر',
        'po_number' => 'PO نمبر',
        'qty' => 'تعداد',
        'rating' => 'ریٹنگ',
        'reason' => 'وجہ',
        'repeat_months' => 'وقفہ',
        'shipping_method_id' => 'ڈیلیوری کا طریقہ',
        'start' => 'وقت',
    ],
];
