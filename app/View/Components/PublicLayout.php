<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class PublicLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public string $primaryColor = '#4F46E5',
        public string $accentColor = '#7C3AED',
    ) {
    }

    public function render(): View
    {
        return view('layouts.public');
    }
}

