<?php

class PageController
{
    public static function terms(): void
    {
        view('terms', ['title' => 'Пользовательское соглашение']);
    }
}
