<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Throwable;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Session\TokenMismatchException;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        // Manejo de errores 419 - Sesión expirada
        $this->renderable(function (Throwable $e, $request) {

            if (
                $e instanceof TokenMismatchException ||
                ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419)
            ) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Tu sesión ha expirado.'
                    ], 419);
                }

                return redirect()->route('login')
                    ->with('error', 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.');
            }
        });

        // Manejo de permisos Spatie
        $this->renderable(function (UnauthorizedException $e, $request) {

            // Si es petición API
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'No autorizado'
                ], 403);
            }

            // WEB → redirigir
            return redirect('/')
                ->with('error', 'No tienes permisos para acceder a esa sección.');
        });
    }
}
