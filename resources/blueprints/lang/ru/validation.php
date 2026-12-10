<?php

return [
    'accepted' => 'Поле «:attribute» должно быть принято.',
    'after' => 'Поле «:attribute» должно быть датой не раньше :date.',
    'after_or_equal' => 'Поле «:attribute» должно быть датой не раньше :date.',
    'before' => 'Поле «:attribute» должно быть датой раньше :date.',
    'between' => [
        'numeric' => 'Поле «:attribute» должно быть от :min до :max.',
        'string' => 'Поле «:attribute» должно содержать от :min до :max символов.',
        'array' => 'Поле «:attribute» должно содержать от :min до :max элементов.',
    ],
    'boolean' => 'Поле «:attribute» должно быть истинным или ложным.',
    'confirmed' => 'Поле «:attribute» не совпадает с подтверждением.',
    'date' => 'Поле «:attribute» должно быть корректной датой.',
    'email' => 'Поле «:attribute» должно быть корректным email-адресом.',
    'exists' => 'Выбранное значение поля «:attribute» некорректно.',
    'in' => 'Выбранное значение поля «:attribute» некорректно.',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'max' => [
        'numeric' => 'Поле «:attribute» не может быть больше :max.',
        'string' => 'Поле «:attribute» не может содержать больше :max символов.',
        'array' => 'Поле «:attribute» не может содержать больше :max элементов.',
    ],
    'min' => [
        'numeric' => 'Поле «:attribute» должно быть не меньше :min.',
        'string' => 'Поле «:attribute» должно содержать не меньше :min символов.',
        'array' => 'Поле «:attribute» должно содержать не меньше :min элементов.',
    ],
    'regex' => 'Поле «:attribute» имеет неверный формат.',
    'required' => 'Поле «:attribute» обязательно для заполнения.',
    'string' => 'Поле «:attribute» должно быть строкой.',
    'unique' => 'Такое значение поля «:attribute» уже используется.',

    'attributes' => [
        'fio' => 'ФИО',
        'login' => 'логин',
        'phone' => 'телефон',
        'email' => 'email',
        'password' => 'пароль',
        'object_title' => 'выбор из списка',
        'event_date' => '@@DATE_LABEL@@',
        'payment' => 'способ оплаты',
        'comment' => 'комментарий',
        'rating' => 'оценка',
        'text' => 'отзыв',
    ],
];
