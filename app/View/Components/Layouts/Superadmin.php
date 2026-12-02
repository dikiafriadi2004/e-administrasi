<?php

namespace App\View\Components\Layouts;

use Illuminate\View\Component;
use Illuminate\View\View;

class Superadmin extends Component
{
    public function __construct(
        public string $title = 'Superadmin'
    ) {}

    public function render(): View
    {
        return view('layouts.superadmin');
    }
}
