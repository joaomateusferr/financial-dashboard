<?php

namespace App\Services;

use \Random\Randomizer;

class Password {

    public static function generatePasswordHash(string $Password): string {

        return password_hash($Password, PASSWORD_ARGON2ID);

    }

    public static function verifyPasswordHash(string $Password, string $Hash): bool {

        return password_verify($Password, $Hash);

    }

    public static function validateMinimumPasswordSecurity(string $Password): array {

        $Result = [];

        if (strlen($Password) < 8 || strlen($Password) > 50)
            $Result[] = 'The password must contain 8 to 50 characters!';

        if (!preg_match('/[A-Z]/', $Password))  //At least one capital letter
            $Result[] = 'The password must contain at least one capital letter!';

        if (!preg_match('/[\W_]/', $Password))    //At least one special character
            $Result[] = 'The password must contain at least one special character!';

        return $Result;

    }

    public static function generateRandomPassword(int $Size): ?string {

        if($Size < 8 || $Size > 50)
            return null;

        $Randomizer = new Randomizer();

        $Lowercase = implode('', range('a', 'z'));
        $Uppercase = implode('', range('A', 'Z'));
        $Numbers = implode('', range('0', '9'));
        $Special = '[]().!@?,;+';
        $All = $Uppercase . $Lowercase . $Numbers . $Special;

        $AllSize = $Size -3;

        $Password = [
            $Randomizer->getBytesFromString($Uppercase, 1),
            $Randomizer->getBytesFromString($Numbers, 1),
            $Randomizer->getBytesFromString($Special, 1),
            $Randomizer->getBytesFromString($All, $AllSize)
        ];

        $Password = implode('', $Randomizer->shuffleArray(str_split(implode('', $Password))));


        if(!empty(self::validateMinimumPasswordSecurity($Password)))
            return null;

        return  $Password;

    }

}