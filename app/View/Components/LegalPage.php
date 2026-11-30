<?php

namespace App\View\Components;

use Illuminate\View\Component;

class LegalPage extends Component
{
    public function __construct(public string $title, public string $description, public string $updated) {}

    public function render()
    {
        return view('legal.layout');
    }
}
