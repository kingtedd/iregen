<?php

namespace App\Controllers;

class SpaController extends BaseController
{
    public function index(): string
    {
        $devServerUrl = rtrim((string) env('spa.devServerUrl', ''), '/');

        return view('spa', [
            'devServerUrl' => $devServerUrl,
        ]);
    }
}
