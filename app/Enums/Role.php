<?php

namespace App\Enums;

/**
 * PHASE 2 (authentication) — the three school roles.
 *
 * The design states role is assigned by the school and checked server-side
 * (AUTH · 03, requirement 08) and that public registration is disabled
 * (requirement 12). The values match the route prefixes registered in
 * PHASE 1 (routes/web.php): guru, kurikulum, tu.
 *
 * An enum is used instead of a free string so an unknown role cannot be
 * persisted or compared by accident.
 */
enum Role: string
{
    case Guru = 'guru';
    case Kurikulum = 'kurikulum';
    case Tu = 'tu';

    /**
     * Human label for the role, used inside the authenticated shell.
     */
    public function label(): string
    {
        return match ($this) {
            self::Guru => 'Guru',
            self::Kurikulum => 'Kurikulum',
            self::Tu => 'Tata Usaha',
        };
    }

    /**
     * The dashboard route name this role lands on after login.
     *
     * The design says post-login redirect must be derived server-side from the
     * role ("Redirect pasca-login wajib berasal dari role server-side",
     * route mapping frame `Mbbu8`), never from a submitted form field.
     */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Guru => 'guru.dashboard',
            self::Kurikulum => 'kurikulum.dashboard',
            self::Tu => 'tu.dashboard',
        };
    }
}
