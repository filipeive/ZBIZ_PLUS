<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SmsService;
use App\Support\Phone\MozambiquePhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public const MAX_ATTEMPTS_PER_OTP = 5;
    public const MAX_FAILURES_PER_USER = 10;
    public const MAX_SENDS_PER_PHONE = 3;
    public const SEND_WINDOW_SECONDS = 900;
    public const OTP_TTL_MINUTES = 15;
    public const NEUTRAL_SENT_MESSAGE = 'Se este número estiver registado, enviámos um código SMS de 6 dígitos, válido por 15 minutos.';

    private const SEND_LIMIT_PREFIX = 'password-otp-send:';
    private const FAILURE_LIMIT_PREFIX = 'password-otp-fail:';

    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link or SMS OTP request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $input = trim((string) $request->input('email', $request->input('identifier', '')));

        if (empty($input)) {
            return back()->withErrors(['email' => 'Por favor, informe o seu e-mail ou número de telemóvel.']);
        }

        // 1. Fluxo por E-mail (quando contém @)
        if (str_contains($input, '@')) {
            $request->merge(['email' => $input]);
            $request->validate([
                'email' => ['required', 'email'],
            ]);

            $status = Password::sendResetLink(
                $request->only('email')
            );

            return $status == Password::RESET_LINK_SENT
                        ? back()->with('status', __($status))
                        : back()->withInput($request->only('email'))
                            ->withErrors(['email' => __($status)]);
        }

        // 2. Fluxo por Telemóvel / SMS (OTP)
        $digitsOnly = preg_replace('/[^0-9]/', '', $input);
        if (strlen($digitsOnly) < 8) {
            return back()->withInput()->withErrors(['email' => 'Número de telemóvel inválido. Digite um contacto válido (ex: 841234567).']);
        }

        $national = MozambiquePhone::national($input);
        $phoneKey = self::SEND_LIMIT_PREFIX . sha1($national ?? $digitsOnly);

        // C13 (SEC-09): a resposta é a mesma para números registados e não registados, e para
        // números que já atingiram o limite de envios; só o SMS deixa de ser enviado.
        $canSend = !RateLimiter::tooManyAttempts($phoneKey, self::MAX_SENDS_PER_PHONE);
        RateLimiter::hit($phoneKey, self::SEND_WINDOW_SECONDS);

        // Nota de segurança: withoutGlobalScopes() é utilizado na recuperação de palavra-passe pré-login;
        // filtra por tenant_id quando o contexto de subdomínio/sessão já estiver identificado.
        $contextTenantId = function_exists('current_tenant_id') ? current_tenant_id() : null;

        $user = User::withoutGlobalScopes()
            ->when($contextTenantId, fn ($q) => $q->where('tenant_id', $contextTenantId))
            ->whereIn('phone', MozambiquePhone::lookupCandidates($input))
            ->first();

        $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

        if ($user && $canSend) {
            $otp = (string) random_int(100000, 999999);
            $targetPhone = $user->phone ?: $digitsOnly;

            Cache::put(self::otpKey($user->id), [
                'otp'        => $otp,
                'user_id'    => $user->id,
                'phone'      => $targetPhone,
                'attempts'   => 0,
                'expires_at' => $expiresAt->getTimestamp(),
            ], $expiresAt);

            SmsService::sendSms(
                $targetPhone,
                "ZBIZ+: O seu codigo de recuperacao de senha e: {$otp}. Valido por 15 minutos."
            );
        } elseif ($user) {
            Log::warning('[PasswordReset] Limite de envios de OTP atingido.', ['user_id' => $user->id]);
        }

        session([
            'password_reset_user_id'    => ($user && $canSend) ? $user->id : null,
            'password_reset_phone'      => MozambiquePhone::mask($input),
            'password_reset_expires_at' => $expiresAt->getTimestamp(),
            'password_reset_attempts'   => 0,
        ]);

        return redirect()->route('password.otp.verify')->with('status', self::NEUTRAL_SENT_MESSAGE);
    }

    /**
     * Exibe o ecrã de inserção do código OTP e nova senha.
     */
    public function showOtpForm(): View|RedirectResponse
    {
        if (!$this->hasActiveResetSession()) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sessão de recuperação expirada. Solicite um novo código.']);
        }

        $phone = session('password_reset_phone');
        return view('auth.verify-otp', compact('phone'));
    }

    /**
     * Valida o código OTP recebido por SMS e redefine a senha.
     *
     * C13 (SEC-02): cada código aceita no máximo MAX_ATTEMPTS_PER_OTP tentativas erradas e
     * cada utilizador MAX_FAILURES_PER_USER falhas por hora, somando todos os códigos.
     */
    public function resetWithOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp'      => ['required', 'string', 'size:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'otp.required'       => 'O código OTP de 6 dígitos é obrigatório.',
            'otp.size'           => 'O código OTP deve conter exatamente 6 dígitos.',
            'password.confirmed' => 'A confirmação da nova palavra-passe não coincide.',
        ]);

        if (!$this->hasActiveResetSession()) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'O código expirou. Por favor, solicite um novo código.']);
        }

        $userId = session('password_reset_user_id');
        $cachedData = $userId ? Cache::get(self::otpKey((int) $userId)) : null;
        $failureKey = self::FAILURE_LIMIT_PREFIX . ($userId ? 'user:' . (int) $userId : 'session:' . session()->getId());

        if (RateLimiter::tooManyAttempts($failureKey, self::MAX_FAILURES_PER_USER)) {
            return $this->abandonReset($userId, 'Demasiadas tentativas falhadas. Aguarde uma hora e solicite um novo código.');
        }

        $submitted = trim((string) $request->input('otp'));
        $valid = is_array($cachedData)
            && isset($cachedData['otp'])
            && hash_equals((string) $cachedData['otp'], $submitted);

        if (!$valid) {
            RateLimiter::hit($failureKey, 3600);

            // Conta as tentativas no código (utilizador real) ou na sessão (número não registado),
            // para que as duas situações respondam da mesma maneira.
            if (is_array($cachedData)) {
                $attempts = (int) ($cachedData['attempts'] ?? 0) + 1;
                $cachedData['attempts'] = $attempts;
                Cache::put(self::otpKey((int) $userId), $cachedData, now()->setTimestamp((int) $cachedData['expires_at']));
            } else {
                $attempts = (int) session('password_reset_attempts', 0) + 1;
                session(['password_reset_attempts' => $attempts]);
            }

            if ($attempts >= self::MAX_ATTEMPTS_PER_OTP) {
                if ($userId) {
                    Log::warning('[PasswordReset] OTP invalidado após tentativas falhadas.', ['user_id' => (int) $userId]);
                }

                return $this->abandonReset($userId, 'O código foi invalidado após demasiadas tentativas erradas. Solicite um novo código.');
            }

            $left = self::MAX_ATTEMPTS_PER_OTP - $attempts;

            return back()->withErrors(['otp' => "Código OTP incorreto ou expirado. Restam {$left} tentativa(s)."]);
        }

        // Nota de segurança: consulta por chave primária validada contra o user_id gravado no cache do OTP.
        $user = User::withoutGlobalScopes()
            ->whereKey((int) $cachedData['user_id'])
            ->first();
        if (!$user || (int) $user->id !== (int) $userId) {
            return $this->abandonReset($userId, 'Utilizador não encontrado.');
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
        ])->save();

        RateLimiter::clear($failureKey);
        Cache::forget(self::otpKey($user->id));
        $this->forgetResetSession();

        return redirect()->route('login')->with('success', 'Palavra-passe redefinida com sucesso! Pode agora iniciar sessão com a sua nova senha.');
    }

    private static function otpKey(int $userId): string
    {
        return "password_reset_otp_{$userId}";
    }

    private function hasActiveResetSession(): bool
    {
        $expiresAt = (int) session('password_reset_expires_at', 0);

        return $expiresAt > now()->getTimestamp();
    }

    private function abandonReset(mixed $userId, string $message): RedirectResponse
    {
        if ($userId) {
            Cache::forget(self::otpKey((int) $userId));
        }
        $this->forgetResetSession();

        return redirect()->route('password.request')->withErrors(['email' => $message]);
    }

    private function forgetResetSession(): void
    {
        session()->forget([
            'password_reset_user_id',
            'password_reset_phone',
            'password_reset_expires_at',
            'password_reset_attempts',
        ]);
    }
}
