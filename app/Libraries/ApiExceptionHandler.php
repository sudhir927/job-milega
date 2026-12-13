<?php

namespace App\Libraries;

use CodeIgniter\Debug\BaseExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\JobSathi;
use Throwable;

/**
 * Global exception handler for API routes.
 * Always emits JSON in the standard envelope: {"status":false,"message":"...","data":{}}.
 */
class ApiExceptionHandler extends BaseExceptionHandler implements ExceptionHandlerInterface
{
    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        if ($statusCode < 400 || $statusCode > 599) {
            $statusCode = 500;
        }

        if ($exception instanceof PageNotFoundException) {
            $statusCode = 404;
        }

        try {
            $response->setStatusCode($statusCode);
        } catch (HTTPException) {
            $statusCode = 500;
            $response->setStatusCode($statusCode);
        }

        while (ob_get_level() > $this->obLevel) {
            ob_end_clean();
        }

        $this->applyCorsHeaders($request, $response);

        $message = $this->resolveMessage($exception, $statusCode);
        $data    = null;

        if (ENVIRONMENT !== 'production') {
            $data = [
                'exception' => $exception::class,
                'file'      => $exception->getFile(),
                'line'      => $exception->getLine(),
            ];
        }

        ApiResponse::error($message, $statusCode, $data, $response)->send();

        if (ENVIRONMENT !== 'testing') {
            // @codeCoverageIgnoreStart
            exit($exitCode);
            // @codeCoverageIgnoreEnd
        }
    }

    private function resolveMessage(Throwable $exception, int $statusCode): string
    {
        if ($statusCode === 404) {
            return $exception->getMessage() !== '' ? $exception->getMessage() : 'Endpoint not found';
        }

        if ($statusCode >= 500 && ENVIRONMENT === 'production') {
            return 'Internal server error';
        }

        return $exception->getMessage() !== '' ? $exception->getMessage() : 'Request failed';
    }

    private function applyCorsHeaders(RequestInterface $request, ResponseInterface $response): void
    {
        $config  = config(JobSathi::class);
        $allowed = trim($config->corsAllowedOrigins);
        $origin  = $request instanceof IncomingRequest ? $request->getHeaderLine('Origin') : '';

        if ($allowed === '*') {
            $response->setHeader('Access-Control-Allow-Origin', '*');
        } elseif ($origin !== '') {
            $origins = array_map('trim', explode(',', $allowed));
            if (in_array($origin, $origins, true)) {
                $response->setHeader('Access-Control-Allow-Origin', $origin);
                $response->setHeader('Vary', 'Origin');
            }
        }

        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->setHeader(
            'Access-Control-Allow-Headers',
            'Authorization, Content-Type, Accept, Origin, X-Requested-With, Accept-Language, X-App-Version'
        );
    }
}
