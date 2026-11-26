<?php

namespace App\View\Components;

use Illuminate\View\Component;

class StudentLayout extends Component
{
    public function __construct(
        public string $title    = 'NeuroLearn – My Portal',
        public string $pageTitle = '',
    ) {}

    public function render()
    {
        return view('layouts.student');
    }
}
