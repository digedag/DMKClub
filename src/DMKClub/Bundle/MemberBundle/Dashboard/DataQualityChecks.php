<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

/**
 * Definition der Prüfungen für das Datenqualitäts-Widget.
 *
 * Die Reihenfolge ist bewusst stabil, damit sich das Widget nicht bei jedem
 * Aufruf anders sortiert.
 */
final class DataQualityChecks
{
    public const BIRTHDAY = 'birthday';
    public const EMAIL = 'email';
    public const ADDRESS = 'address';
    public const PRIVACY = 'privacy';
    public const BANK_ACCOUNT = 'bank_account';

    /**
     * @return array<string, string> Prüfschlüssel => Übersetzungsschlüssel
     */
    public static function all(): array
    {
        return [
            self::BIRTHDAY => 'dmkclub.member.dashboard.data_quality.check.birthday',
            self::EMAIL => 'dmkclub.member.dashboard.data_quality.check.email',
            self::ADDRESS => 'dmkclub.member.dashboard.data_quality.check.address',
            self::PRIVACY => 'dmkclub.member.dashboard.data_quality.check.privacy',
            self::BANK_ACCOUNT => 'dmkclub.member.dashboard.data_quality.check.bank_account',
        ];
    }

    public static function isValid(string $check): bool
    {
        return isset(self::all()[$check]);
    }
}
