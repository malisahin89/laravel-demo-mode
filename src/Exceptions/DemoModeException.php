<?php

namespace MaliSahin89\DemoMode\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DemoModeException extends HttpException
{
    public static function make(): static
    {
        return new static(
            (int) config('demo-mode.response_code', 403),
            (string) config('demo-mode.message', 'Demo modunda bu işlem gerçekleştirilemez.')
        );
    }

    /**
     * - JSON/API isteği: {"message": "..."} + 403
     * - Klasik form gönderimi (POST/PUT/PATCH/DELETE): önceki sayfaya geri döner,
     *   mesajı session'a yazar, girilen verileri korur (web_response = 'back').
     * - Diğer durumlar: Laravel'in standart 403 sayfası.
     */
    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $this->getMessage()], $this->getStatusCode());
        }

        if ($redirect = $this->redirectBack($request)) {
            return $redirect;
        }

        return false; // Laravel varsayılan HttpException işleyişine bırak.
    }

    protected function redirectBack(Request $request): ?RedirectResponse
    {
        if (config('demo-mode.web_response', 'back') !== 'back'
            || $request->isMethodSafe()              // GET/HEAD: yönlendirme döngüsü riski
            || $request->hasHeader('X-Livewire')     // Livewire kendi yolunu kullanır
            || ! $request->hasSession()) {
            return null;
        }

        $previous = $request->headers->get('referer') ?: $request->session()->previousUrl();

        if (blank($previous) || $previous === $request->fullUrl()) {
            return null;
        }

        $request->session()->flash(config('demo-mode.flash_key', 'error'), $this->getMessage());
        // input(): yalnızca form alanları (yüklenen dosyalar session'a yazılamaz).
        $request->session()->flashInput(\Illuminate\Support\Arr::except(
            $request->input(),
            ['password', 'password_confirmation', 'current_password', '_token', '_method']
        ));

        return new RedirectResponse($previous);
    }
}
