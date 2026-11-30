<?php

use App\Support\Phone;

it('normaliza teléfonos de El Salvador a E.164', function (string $input, ?string $expected) {
    expect(Phone::normalize($input))->toBe($expected);
})->with([
    ['7000-1234', '+50370001234'],
    ['7000 1234', '+50370001234'],
    ['+503 7000-1234', '+50370001234'],
    ['50322637410', '+50322637410'],
    ['6123-4567', '+50361234567'],
    ['1234-5678', null],          // no empieza en 2, 6 o 7
    ['7000-123', null],           // 7 dígitos
    ['+1 305 555 1234', null],    // otro país
    ['', null],
]);

it('muestra el teléfono en formato local', function () {
    expect(Phone::display('+50370001234'))->toBe('7000-1234')
        ->and(Phone::forWhatsapp('+50370001234'))->toBe('50370001234');
});
