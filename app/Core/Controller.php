<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;

abstract class Controller
{
    protected function view(string $view, array $data = [], int $status = 200): Response
    {
        return new Response(View::make($view, $data), $status);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function back(string $fallback = '/'): Response
    {
        return Response::redirect(previous_url($fallback));
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    /**
     * Valide la requête ; en cas d'échec, redirige vers le formulaire avec erreurs et saisie.
     */
    protected function validate(Request $request, array $rules, array $labels = []): array
    {
        $validator = new Validator($request->all(), $rules, $labels);
        if (!$validator->passes()) {
            throw new ValidationException($validator->errors(), $request->all());
        }
        return $validator->validated();
    }

    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            throw new HttpException(403);
        }
    }

    protected function success(string $message): void
    {
        Session::flash('success', $message);
    }

    protected function error(string $message): void
    {
        Session::flash('error', $message);
    }
}
