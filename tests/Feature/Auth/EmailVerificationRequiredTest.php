<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmailVerificationRequiredTest extends TestCase
{
    public function test_user_model_requires_email_verification(): void
    {
        $this->assertInstanceOf(MustVerifyEmail::class, new User);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function verifiedRouteProvider(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'profile select' => ['profiles.select'],
            'profiles index' => ['profiles.index'],
            'profile switch' => ['profiles.switch'],
            'pin verify' => ['pin.verify'],
            'usage' => ['usage.index'],
            'themes store' => ['themes.store'],
            'api books index' => ['books.index'],
            'api character chat' => ['api.characters.chat.conversation'],
        ];
    }

    #[DataProvider('verifiedRouteProvider')]
    public function test_app_routes_require_verified_email(string $routeName): void
    {
        $this->assertContains('verified', $this->middlewareFor($routeName));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function accountRouteProvider(): array
    {
        return [
            'profile edit' => ['profile.edit'],
            'profile update' => ['profile.update'],
            'password edit' => ['user-password.edit'],
            'two factor' => ['two-factor.show'],
            'appearance' => ['appearance.edit'],
            'verification notice' => ['verification.notice'],
            'verification send' => ['verification.send'],
            'logout' => ['logout'],
        ];
    }

    #[DataProvider('accountRouteProvider')]
    public function test_account_routes_remain_reachable_while_unverified(string $routeName): void
    {
        $this->assertNotContains('verified', $this->middlewareFor($routeName));
    }

    /**
     * @return list<string>
     */
    private function middlewareFor(string $routeName): array
    {
        $route = Route::getRoutes()->getByName($routeName);

        $this->assertNotNull($route, "Route [{$routeName}] is not registered.");

        return $route->gatherMiddleware();
    }
}
