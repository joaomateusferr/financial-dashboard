<?php

namespace App\Constants;

class UsersConstants {

    private const DefaultType = 'STANDARD';
    private const SupportedTypes = ['STANDARD','ADMIN'];
    private const DefaultRootData = ['Name' => 'Root', 'Identifier' => 'root'];

    public static function getDefaultType() {

        return self::DefaultType;

    }

    public static function getSupportedTypes() : array {

        return self::SupportedTypes;

    }

    public static function getDefaultRootData() : array {

        $RootData = self::DefaultRootData;
        $RootData['Email'] = 'root@'.$_SERVER['DOMAIN'];
        $RootData['Password'] = $_SERVER['ROOT_USER_PASSWORD'];

        return $RootData;

    }

    public static function getDefaultContactEmail() : string {

        return 'contact@'.$_SERVER['DOMAIN'];

    }

}