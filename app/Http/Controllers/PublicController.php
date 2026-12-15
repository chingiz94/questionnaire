<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerRequest;
use App\Services\Participation;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function show(Request $request, string $code, Participation $service)
    {
        return $service->handle($request, $code);
    }

    public function store(AnswerRequest $request, string $code, Participation $service)
    {
        return $service->handle($request, $code);
    }

    public function thanks()
    {
        abort_unless(session('finished'), 404);

        return view('message', ['message' => 'Спасибо за прохождение опроса']);
    }
}
