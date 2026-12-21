<?php

namespace App\Helpers;

use App\Services\Random;

class SessionHelper {

    private const StandardDuration = 1445; //24 mins and 5 seconds
    private const RememberDuration = 86400; //1 day


    public static function generateToken() : string {

        return Random::generateToken();

    }

    public static function getStandardDuration() : int {

        return self::StandardDuration;

    }

    public static function getRememberDuration() : int {

        return self::RememberDuration;

    }

}